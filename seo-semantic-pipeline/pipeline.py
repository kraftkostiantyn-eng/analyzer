import argparse
import csv
import json
from dataclasses import dataclass
from difflib import SequenceMatcher
from pathlib import Path
from typing import Dict, Iterable, List, Optional, Tuple


@dataclass
class KeywordRecord:
    keyword: str
    volume: Optional[int] = None


@dataclass
class Cluster:
    name: str
    keywords: List[KeywordRecord]


SIMILARITY_FIELDS = ("keyword", "phrase")


def load_keywords(path: Path) -> List[KeywordRecord]:
    if not path.exists():
        raise FileNotFoundError(f"Input file not found: {path}")

    if path.suffix.lower() == ".csv":
        return _load_csv(path)

    return _load_text(path)


def _load_csv(path: Path) -> List[KeywordRecord]:
    with path.open(newline="", encoding="utf-8") as csvfile:
        reader = csv.DictReader(csvfile)
        keyword_field = _find_keyword_field(reader.fieldnames)
        if not keyword_field:
            raise ValueError(
                "CSV must contain a keyword column (accepted headers: keyword, phrase)."
            )

        keywords: List[KeywordRecord] = []
        for row in reader:
            keyword = (row.get(keyword_field) or "").strip()
            if not keyword:
                continue
            volume = _parse_int(row.get("volume") or row.get("search_volume"))
            keywords.append(KeywordRecord(keyword=keyword, volume=volume))
    return keywords


def _find_keyword_field(headers: Optional[Iterable[str]]) -> Optional[str]:
    if not headers:
        return None
    lowered = {h.lower(): h for h in headers}
    for key in SIMILARITY_FIELDS:
        if key in lowered:
            return lowered[key]
    return None


def _parse_int(value: Optional[str]) -> Optional[int]:
    if not value:
        return None
    try:
        return int(float(value))
    except (TypeError, ValueError):
        return None


def _load_text(path: Path) -> List[KeywordRecord]:
    with path.open(encoding="utf-8") as handle:
        lines = [line.strip() for line in handle.readlines()]
    return [KeywordRecord(keyword=line) for line in lines if line]


def similarity(a: str, b: str) -> float:
    return SequenceMatcher(None, a.lower(), b.lower()).ratio()


def cluster_keywords(
    keywords: List[KeywordRecord], threshold: float, min_cluster_size: int
) -> Tuple[List[Cluster], List[str]]:
    clusters: List[Cluster] = []
    ungrouped: List[str] = []

    for record in keywords:
        placed = False
        for cluster in clusters:
            if _is_similar_to_cluster(record.keyword, cluster, threshold):
                cluster.keywords.append(record)
                placed = True
                break

        if not placed:
            clusters.append(Cluster(name=record.keyword, keywords=[record]))

    retained: List[Cluster] = []
    for cluster in clusters:
        if len(cluster.keywords) >= min_cluster_size:
            retained.append(cluster)
        else:
            ungrouped.extend(record.keyword for record in cluster.keywords)

    return retained, ungrouped


def _is_similar_to_cluster(keyword: str, cluster: Cluster, threshold: float) -> bool:
    return any(similarity(keyword, item.keyword) >= threshold for item in cluster.keywords)


def build_stats(clusters: List[Cluster], ungrouped: List[str]) -> Dict[str, int]:
    total_keywords = sum(len(c.keywords) for c in clusters) + len(ungrouped)
    return {
        "total_keywords": total_keywords,
        "total_clusters": len(clusters),
        "ungrouped_keywords": len(ungrouped),
    }


def serialize_output(
    clusters: List[Cluster], ungrouped: List[str], stats: Dict[str, int]
) -> Dict[str, object]:
    serialized_clusters = [
        {
            "name": cluster.name,
            "keywords": [
                {"keyword": record.keyword, "volume": record.volume}
                for record in cluster.keywords
            ],
        }
        for cluster in clusters
    ]
    return {
        "stats": stats,
        "clusters": serialized_clusters,
        "ungrouped": ungrouped,
    }


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description="Semantic clustering pipeline for SEO keywords")
    parser.add_argument(
        "--input", "-i", required=True, help="Path to CSV or text file with keywords"
    )
    parser.add_argument(
        "--threshold",
        "-t",
        type=float,
        default=0.7,
        help="Similarity threshold (0-1) used to join keywords into clusters",
    )
    parser.add_argument(
        "--min-cluster-size",
        type=int,
        default=1,
        help="Minimum size for a cluster to be retained",
    )
    parser.add_argument(
        "--output",
        "-o",
        help="Optional path to write JSON output; prints to stdout if omitted",
    )
    return parser.parse_args()


def main() -> None:
    args = parse_args()
    keywords = load_keywords(Path(args.input))
    clusters, ungrouped = cluster_keywords(
        keywords=keywords, threshold=args.threshold, min_cluster_size=args.min_cluster_size
    )
    stats = build_stats(clusters, ungrouped)
    payload = serialize_output(clusters, ungrouped, stats)

    output = json.dumps(payload, indent=2, ensure_ascii=False)
    if args.output:
        Path(args.output).write_text(output, encoding="utf-8")
    else:
        print(output)


if __name__ == "__main__":
    main()
