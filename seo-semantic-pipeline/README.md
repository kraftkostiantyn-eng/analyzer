# SEO Semantic Pipeline

This directory contains a lightweight, scriptable pipeline for clustering SEO keywords by semantic similarity. It is intended for quick experiments and data preparation before sending the data to a richer UI like the Keyword Clustering App.

## Features

- Accepts CSV files with a `keyword` column or plain text files with one keyword per line.
- Simple semantic grouping based on character-level similarity (tuned by a threshold flag).
- Optional volume support to keep basic metrics when present.
- JSON output with clusters and dataset-level stats.

## Usage

Run the pipeline with Python 3.10+:

```bash
python seo-semantic-pipeline/pipeline.py --input keywords.csv --threshold 0.72 --min-cluster-size 2 --output clusters.json
```

### Arguments

- `--input` (required): Path to a CSV or text file containing keywords. CSV files should include a `keyword` header (case-insensitive). For text files, the script treats each non-empty line as a keyword.
- `--threshold` (default: `0.7`): Minimum similarity (0–1) for two keywords to be placed in the same cluster.
- `--min-cluster-size` (default: `1`): Minimum number of keywords required for a cluster to be kept. Smaller groups are reported as ungrouped keywords.
- `--output` (optional): Path to save the JSON result. If omitted, the result is printed to stdout.

### Output structure

The JSON payload looks like this:

```json
{
  "stats": {
    "total_keywords": 123,
    "total_clusters": 18,
    "ungrouped_keywords": 7
  },
  "clusters": [
    {
      "name": "first keyword",
      "keywords": [
        { "keyword": "first keyword", "volume": 150 },
        { "keyword": "first keywords", "volume": 140 }
      ]
    }
  ],
  "ungrouped": ["single keyword"]
}
```

## Notes

This script favors clarity over performance. For large datasets or production-grade clustering, replace the `SequenceMatcher` similarity check with a vector-based approach and parallel processing.
