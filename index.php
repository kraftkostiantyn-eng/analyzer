import * as React from "react";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Slider } from "@/components/ui/slider";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";
import { Label } from "@/components/ui/label";
import { Switch } from "@/components/ui/switch";
import { Textarea } from "@/components/ui/textarea";

// ---- Типи даних ----

type KeywordItem = {
  keyword: string;
  volume: number;
};

type Cluster = {
  id: string;
  name: string;
  keywords: KeywordItem[];
  metrics: {
    totalVolume: number;
    keywordCount: number;
  };
};

type Stats = {
  totalKeywords: number;
  totalVolume: number;
  totalGroups: number;
  ungroupedKeywords: number;
};

export default function KeywordClusteringApp() {
  // Step 0/1: джерело даних
  const [sourceType, setSourceType] = React.useState<"file" | "ahrefs_mcp" | "manual">("file");

  // Файл / ручний ввод
  const [file, setFile] = React.useState<File | null>(null);
  const [manualKeywords, setManualKeywords] = React.useState("");

  // Мова та базові налаштування
  const [language, setLanguage] = React.useState("en");
  const [similarity, setSimilarity] = React.useState(5); // 1–10
  const [clusterMethod, setClusterMethod] = React.useState("hybrid");
  const [clusteringMode, setClusteringMode] = React.useState<"soft" | "hard">("soft");

  // Інтент
  const [intentFilter, setIntentFilter] = React.useState("any");
  const [intentWarmth, setIntentWarmth] = React.useState(5); // 1–10

  // Розмір кластера
  const [minClusterSize, setMinClusterSize] = React.useState(1);

  // Фільтри частотність / складність
  const [minVolume, setMinVolume] = React.useState(10);
  const [maxVolume, setMaxVolume] = React.useState(1_000_000);
  const [maxDifficulty, setMaxDifficulty] = React.useState(60);

  // Фільтри за типом ключів
  const [excludeBrand, setExcludeBrand] = React.useState(false);
  const [onlyQuestions, setOnlyQuestions] = React.useState(false);
  const [excludeNavigational, setExcludeNavigational] = React.useState(false);
  const [minWords, setMinWords] = React.useState(1);
  const [maxWords, setMaxWords] = React.useState(10);

  // SERP-настройки
  const [serpEngine, setSerpEngine] = React.useState("google");
  const [serpRegion, setSerpRegion] = React.useState("google.com");
  const [serpDepth, setSerpDepth] = React.useState(10); // топ-10/20

  // AI режими
  const [aiMode, setAiMode] = React.useState<"off" | "intent" | "assist" | "full">("assist");

  // Ahrefs MCP
  const [fillMissingMetrics, setFillMissingMetrics] = React.useState(false);
  const [expandWithRelated, setExpandWithRelated] = React.useState(false);
  const [expandType, setExpandType] = React.useState("similar"); // similar/questions/also_rank_for

  // Пресети
  const [preset, setPreset] = React.useState("custom");

  // Колонки та мапінг (для файлів)
  const [columns, setColumns] = React.useState<string[]>([]);
  const [columnMap, setColumnMap] = React.useState({
    keyword: "",
    volume: "",
    kd: "",
    cpc: "",
    url: "",
    country: "",
  });

  // Кластери-результати + статистика
  const [clusters, setClusters] = React.useState<Cluster[]>([]);
  const [stats, setStats] = React.useState<Stats | null>(null);
  const [selectedClusterId, setSelectedClusterId] = React.useState<string | null>(null);

  const selectedCluster =
    clusters.find((c) => c.id === selectedClusterId) || null;

  // --- Handlers ---

  const handleFileChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    if (!e.target.files || e.target.files.length === 0) return;
    const f = e.target.files[0];
    setFile(f);

    // Простий парсинг заголовка CSV для прототипу
    if (f.name.endsWith(".csv")) {
      const reader = new FileReader();
      reader.onload = (event) => {
        const text = String(event.target?.result || "");
        const firstLine = text.split(/\r?\n/)[0] || "";
        const headers = firstLine
          .split(",")
          .map((h) => h.trim())
          .filter(Boolean);
        setColumns(headers);
      };
      reader.readAsText(f);
    } else {
      // Для xlsx у прототипі просто даємо дефолтні назви
      setColumns(["keyword", "volume", "kd", "cpc", "url", "country"]);
    }
  };

  const handleColumnMapChange = (field: keyof typeof columnMap, value: string) => {
    setColumnMap((prev) => ({ ...prev, [field]: value }));
  };

  const applyPreset = (presetKey: string) => {
    setPreset(presetKey);
    switch (presetKey) {
      case "newbie":
        setSimilarity(8);
        setIntentWarmth(9);
        setMaxDifficulty(30);
        setMinVolume(10);
        break;
      case "intermediate":
        setSimilarity(7);
        setIntentWarmth(7);
        setMaxDifficulty(50);
        setMinVolume(50);
        break;
      case "authority":
        setSimilarity(6);
        setIntentWarmth(8);
        setMaxDifficulty(70);
        setMinVolume(500);
        break;
      case "blog":
        setSimilarity(5);
        setIntentWarmth(3);
        setMaxDifficulty(40);
        setMinVolume(100);
        break;
      case "ecommerce_aggressive":
        setSimilarity(7);
        setIntentWarmth(10);
        setMaxDifficulty(60);
        setMinVolume(100);
        break;
      default:
        break;
    }
  };

  const handleSubmit = async () => {
    const formData = new FormData();

    formData.append("sourceType", sourceType);
    formData.append("language", language);
    formData.append("similarity", similarity.toString());
    formData.append("clusterMethod", clusterMethod);
    formData.append("clusteringMode", clusteringMode);

    formData.append("intentFilter", intentFilter);
    formData.append("intentWarmth", intentWarmth.toString());

    formData.append("minClusterSize", minClusterSize.toString());

    formData.append("minVolume", String(minVolume));
    formData.append("maxVolume", String(maxVolume));
    formData.append("maxDifficulty", String(maxDifficulty));

    formData.append("excludeBrand", String(excludeBrand));
    formData.append("onlyQuestions", String(onlyQuestions));
    formData.append("excludeNavigational", String(excludeNavigational));
    formData.append("minWords", String(minWords));
    formData.append("maxWords", String(maxWords));

    formData.append("serpEngine", serpEngine);
    formData.append("serpRegion", serpRegion);
    formData.append("serpDepth", String(serpDepth));

    formData.append("aiMode", aiMode);

    formData.append("fillMissingMetrics", String(fillMissingMetrics));
    formData.append("expandWithRelated", String(expandWithRelated));
    formData.append("expandType", expandType);

    formData.append("preset", preset);

    formData.append("columnMap", JSON.stringify(columnMap));

    if (sourceType === "file" && file) {
      formData.append("file", file);
    }
    if (sourceType === "manual") {
      formData.append("manualKeywords", manualKeywords);
    }

    const res = await fetch("/api/cluster", {
      method: "POST",
      body: formData,
    });

    const data = await res.json();
    setClusters(data.clusters || []);
    setStats(data.stats || null);

    if (data.clusters && data.clusters.length > 0) {
      setSelectedClusterId(data.clusters[0].id);
    } else {
      setSelectedClusterId(null);
    }
  };

  // --- UI ---

  return (
    <div className="max-w-6xl mx-auto p-6 space-y-6">
      {/* STEP 0: джерело даних */}
      <Card>
        <CardContent className="p-4 space-y-4">
          <h2 className="text-xl font-semibold">Step 0: Джерело семантики</h2>

          <div className="space-y-2">
            <Label>Звідки беремо ключі?</Label>
            <Select
              value={sourceType}
              onValueChange={(v: any) => setSourceType(v)}
            >
              <SelectTrigger className="w-[260px]">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="file">Файл (Ahrefs CSV/XLSX)</SelectItem>
                <SelectItem value="ahrefs_mcp">Ahrefs MCP / API</SelectItem>
                <SelectItem value="manual">Ручний ввод</SelectItem>
              </SelectContent>
            </Select>
          </div>

          {sourceType === "file" && (
            <div className="space-y-4 mt-4">
              <h3 className="font-medium">1. Завантаження файлу</h3>
              <Input type="file" accept=".csv,.xlsx" onChange={handleFileChange} />

              {columns.length > 0 && (
                <div className="space-y-3 mt-4">
                  <h4 className="font-medium">2. Мапінг колонок</h4>
                  <p className="text-sm text-muted-foreground">
                    Обери, які колонки відповідають keyword, volume, KD, CPC тощо.
                  </p>

                  <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                      <Label>Keyword</Label>
                      <Select
                        value={columnMap.keyword}
                        onValueChange={(v) => handleColumnMapChange("keyword", v)}
                      >
                        <SelectTrigger>
                          <SelectValue placeholder="Колонка з ключами" />
                        </SelectTrigger>
                        <SelectContent>
                          {columns.map((c) => (
                            <SelectItem key={c} value={c}>
                              {c}
                            </SelectItem>
                          ))}
                        </SelectContent>
                      </Select>
                    </div>

                    <div>
                      <Label>Search volume</Label>
                      <Select
                        value={columnMap.volume}
                        onValueChange={(v) => handleColumnMapChange("volume", v)}
                      >
                        <SelectTrigger>
                          <SelectValue placeholder="Колонка з volume" />
                        </SelectTrigger>
                        <SelectContent>
                          {columns.map((c) => (
                            <SelectItem key={c} value={c}>
                              {c}
                            </SelectItem>
                          ))}
                        </SelectContent>
                      </Select>
                    </div>

                    <div>
                      <Label>KD / Difficulty</Label>
                      <Select
                        value={columnMap.kd}
                        onValueChange={(v) => handleColumnMapChange("kd", v)}
                      >
                        <SelectTrigger>
                          <SelectValue placeholder="Колонка з KD" />
                        </SelectTrigger>
                        <SelectContent>
                          {columns.map((c) => (
                            <SelectItem key={c} value={c}>
                              {c}
                            </SelectItem>
                          ))}
                        </SelectContent>
                      </Select>
                    </div>

                    <div>
                      <Label>CPC</Label>
                      <Select
                        value={columnMap.cpc}
                        onValueChange={(v) => handleColumnMapChange("cpc", v)}
                      >
                        <SelectTrigger>
                          <SelectValue placeholder="Колонка з CPC" />
                        </SelectTrigger>
                        <SelectContent>
                          {columns.map((c) => (
                            <SelectItem key={c} value={c}>
                              {c}
                            </SelectItem>
                          ))}
                        </SelectContent>
                      </Select>
                    </div>

                    <div>
                      <Label>URL (якщо є)</Label>
                      <Select
                        value={columnMap.url}
                        onValueChange={(v) => handleColumnMapChange("url", v)}
                      >
                        <SelectTrigger>
                          <SelectValue placeholder="Колонка з URL" />
                        </SelectTrigger>
                        <SelectContent>
                          {columns.map((c) => (
                            <SelectItem key={c} value={c}>
                              {c}
                            </SelectItem>
                          ))}
                        </SelectContent>
                      </Select>
                    </div>

                    <div>
                      <Label>Country / Locale</Label>
                      <Select
                        value={columnMap.country}
                        onValueChange={(v) => handleColumnMapChange("country", v)}
                      >
                        <SelectTrigger>
                          <SelectValue placeholder="Колонка з країною" />
                        </SelectTrigger>
                        <SelectContent>
                          {columns.map((c) => (
                            <SelectItem key={c} value={c}>
                              {c}
                            </SelectItem>
                          ))}
                        </SelectContent>
                      </Select>
                    </div>
                  </div>
                </div>
              )}
            </div>
          )}

          {sourceType === "ahrefs_mcp" && (
            <div className="space-y-3 mt-4">
              <p className="text-sm text-muted-foreground">
                Тут буде підключення до Ahrefs MCP / API: вибір домену, URL, типу вигрузки.
              </p>
            </div>
          )}

          {sourceType === "manual" && (
            <div className="space-y-3 mt-4">
              <Label>Встав ключові слова (по одному в рядок)</Label>
              <Textarea
                rows={6}
                value={manualKeywords}
                onChange={(e) => setManualKeywords(e.target.value)}
                placeholder={"keyword 1\nkeyword 2\nkeyword 3"}
              />
            </div>
          )}
        </CardContent>
      </Card>

      {/* STEP 2: настройки кластеризації */}
      <Card>
        <CardContent className="p-4 space-y-6">
          <h2 className="text-xl font-semibold">
            Step 2: Налаштування кластеризації та фільтрації
          </h2>

          {/* Пресети */}
          <div className="space-y-2">
            <Label>Пресет стратегії</Label>
            <Select value={preset} onValueChange={(v) => applyPreset(v)}>
              <SelectTrigger className="w-[260px]">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="custom">Custom</SelectItem>
                <SelectItem value="newbie">New site (easy keywords)</SelectItem>
                <SelectItem value="intermediate">Intermediate</SelectItem>
                <SelectItem value="authority">Authority site</SelectItem>
                <SelectItem value="blog">Content blog</SelectItem>
                <SelectItem value="ecommerce_aggressive">
                  Aggressive e-commerce
                </SelectItem>
              </SelectContent>
            </Select>
          </div>

          {/* Мова + метод */}
          <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div className="space-y-2">
              <Label>Мова</Label>
              <Select value={language} onValueChange={setLanguage}>
                <SelectTrigger>
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="en">English</SelectItem>
                  <SelectItem value="es">Spanish</SelectItem>
                </SelectContent>
              </Select>
            </div>

            <div className="space-y-2">
              <Label>Метод кластеризації</Label>
              <Select value={clusterMethod} onValueChange={setClusterMethod}>
                <SelectTrigger>
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="token">Token-based</SelectItem>
                  <SelectItem value="serp">SERP-based</SelectItem>
                  <SelectItem value="embedding">Embedding-based</SelectItem>
                  <SelectItem value="hybrid">Hybrid</SelectItem>
                </SelectContent>
              </Select>
            </div>

            <div className="space-y-2">
              <Label>Режим кластеризації</Label>
              <Select
                value={clusteringMode}
                onValueChange={(v: any) => setClusteringMode(v)}
              >
                <SelectTrigger>
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="soft">
                    Soft (ключ може бути в кількох кластерах)
                  </SelectItem>
                  <SelectItem value="hard">
                    Hard (один ключ = один кластер)
                  </SelectItem>
                </SelectContent>
              </Select>
            </div>
          </div>

          {/* Схожість, інтент, розмір */}
          <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div className="space-y-2">
              <Label>Рівень семантичної схожості: {similarity}</Label>
              <Slider
                min={1}
                max={10}
                step={1}
                value={[similarity]}
                onValueChange={([v]) => setSimilarity(v)}
              />
            </div>

            <div className="space-y-2">
              <Label>Теплота інтенції: {intentWarmth}</Label>
              <Slider
                min={1}
                max={10}
                step={1}
                value={[intentWarmth]}
                onValueChange={([v]) => setIntentWarmth(v)}
              />
            </div>

            <div className="space-y-2">
              <Label>Мінімальний розмір кластера: {minClusterSize}</Label>
              <Slider
                min={1}
                max={20}
                step={1}
                value={[minClusterSize]}
                onValueChange={([v]) => setMinClusterSize(v)}
              />
            </div>
          </div>

          {/* Фільтри по інтенції та типу ключів */}
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div className="space-y-3">
              <Label>Фільтр по типу інтенції</Label>
              <Select value={intentFilter} onValueChange={setIntentFilter}>
                <SelectTrigger className="w-[260px]">
                  <SelectValue placeholder="Усі типи інтенції" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="any">Усі</SelectItem>
                  <SelectItem value="informational">Інформаційні</SelectItem>
                  <SelectItem value="commercial">Комерційні</SelectItem>
                  <SelectItem value="transactional">Транзакційні</SelectItem>
                </SelectContent>
              </Select>

              <div className="flex items-center space-x-2">
                <Switch
                  checked={onlyQuestions}
                  onCheckedChange={setOnlyQuestions}
                />
                <Label>Залишити тільки запитання</Label>
              </div>

              <div className="flex items-center space-x-2">
                <Switch
                  checked={excludeNavigational}
                  onCheckedChange={setExcludeNavigational}
                />
                <Label>Виключити навігаційні запити</Label>
              </div>

              <div className="flex items-center space-x-2">
                <Switch
                  checked={excludeBrand}
                  onCheckedChange={setExcludeBrand}
                />
                <Label>Виключити бренд-запити конкурента</Label>
              </div>
            </div>

            <div className="space-y-3">
              <Label>Довжина ключових слів (кількість слів)</Label>
              <div className="grid grid-cols-2 gap-3">
                <div>
                  <Label className="text-xs">Мінімум</Label>
                  <Input
                    type="number"
                    value={minWords}
                    onChange={(e) =>
                      setMinWords(Number(e.target.value) || 0)
                    }
                  />
                </div>
                <div>
                  <Label className="text-xs">Максимум</Label>
                  <Input
                    type="number"
                    value={maxWords}
                    onChange={(e) =>
                      setMaxWords(Number(e.target.value) || 0)
                    }
                  />
                </div>
              </div>

              <Label className="mt-2">Частотність та складність</Label>
              <div className="grid grid-cols-3 gap-3">
                <div>
                  <Label className="text-xs">Min volume</Label>
                  <Input
                    type="number"
                    value={minVolume}
                    onChange={(e) =>
                      setMinVolume(Number(e.target.value) || 0)
                    }
                  />
                </div>
                <div>
                  <Label className="text-xs">Max volume</Label>
                  <Input
                    type="number"
                    value={maxVolume}
                    onChange={(e) =>
                      setMaxVolume(Number(e.target.value) || 0)
                    }
                  />
                </div>
                <div>
                  <Label className="text-xs">Max KD</Label>
                  <Input
                    type="number"
                    value={maxDifficulty}
                    onChange={(e) =>
                      setMaxDifficulty(Number(e.target.value) || 0)
                    }
                  />
                </div>
              </div>
            </div>
          </div>

          {/* SERP налаштування */}
          <div className="space-y-3">
            <h3 className="font-medium">SERP-кластеризація</h3>
            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div className="space-y-2">
                <Label>Пошукова система</Label>
                <Select value={serpEngine} onValueChange={setSerpEngine}>
                  <SelectTrigger>
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="google">Google</SelectItem>
                  </SelectContent>
                </Select>
              </div>
              <div className="space-y-2">
                <Label>Регіон (ccTLD)</Label>
                <Select value={serpRegion} onValueChange={setSerpRegion}>
                  <SelectTrigger>
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="google.com">
                      google.com (Global/US)
                    </SelectItem>
                    <SelectItem value="google.es">google.es (Spain)</SelectItem>
                    <SelectItem value="google.co.uk">
                      google.co.uk (UK)
                    </SelectItem>
                  </SelectContent>
                </Select>
              </div>
              <div className="space-y-2">
                <Label>Глибина SERP: топ-{serpDepth}</Label>
                <Slider
                  min={10}
                  max={20}
                  step={10}
                  value={[serpDepth]}
                  onValueChange={([v]) => setSerpDepth(v)}
                />
              </div>
            </div>
          </div>

          {/* AI та Ahrefs MCP */}
          <div className="space-y-4">
            <h3 className="font-medium">AI та Ahrefs</h3>

            <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div className="space-y-2">
                <Label>Режим використання DeepSeek AI</Label>
                <Select
                  value={aiMode}
                  onValueChange={(v: any) => setAiMode(v)}
                >
                  <SelectTrigger>
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="off">Вимкнено</SelectItem>
                    <SelectItem value="intent">
                      Тільки класифікація інтенції
                    </SelectItem>
                    <SelectItem value="assist">
                      Допомога в кластеризації
                    </SelectItem>
                    <SelectItem value="full">
                      Повна AI-кластеризація
                    </SelectItem>
                  </SelectContent>
                </Select>
              </div>

              <div className="space-y-2">
                <Label>Ahrefs MCP – додаткові дії</Label>
                <div className="flex items-center space-x-2">
                  <Switch
                    checked={fillMissingMetrics}
                    onCheckedChange={setFillMissingMetrics}
                  />
                  <span className="text-sm">
                    Добивати відсутні volume/KD через Ahrefs
                  </span>
                </div>
                <div className="flex items-center space-x-2">
                  <Switch
                    checked={expandWithRelated}
                    onCheckedChange={setExpandWithRelated}
                  />
                  <span className="text-sm">
                    Розширювати кластери додатковими ключами
                  </span>
                </div>
                {expandWithRelated && (
                  <div className="mt-2">
                    <Label className="text-xs">Тип розширення</Label>
                    <Select value={expandType} onValueChange={setExpandType}>
                      <SelectTrigger>
                        <SelectValue />
                      </SelectTrigger>
                      <SelectContent>
                        <SelectItem value="similar">Схожі ключі</SelectItem>
                        <SelectItem value="questions">Questions</SelectItem>
                        <SelectItem value="also_rank_for">
                          Also rank for
                        </SelectItem>
                      </SelectContent>
                    </Select>
                  </div>
                )}
              </div>
            </div>
          </div>

          <div className="pt-2">
            <Button onClick={handleSubmit}>Запустити кластеризацію</Button>
          </div>
        </CardContent>
      </Card>

      {/* STEP 2.5: загальна статистика */}
      {stats && (
        <Card>
          <CardContent className="p-4 grid grid-cols-1 md:grid-cols-4 gap-4">
            <div className="space-y-1">
              <div className="text-xs uppercase text-muted-foreground">
                Всього слів
              </div>
              <div className="text-xl font-semibold">
                {stats.totalKeywords.toLocaleString()}
              </div>
            </div>

            <div className="space-y-1">
              <div className="text-xs uppercase text-muted-foreground">
                Загальна частота
              </div>
              <div className="text-xl font-semibold">
                {stats.totalVolume.toLocaleString()}
              </div>
            </div>

            <div className="space-y-1">
              <div className="text-xs uppercase text-muted-foreground">
                Всього груп
              </div>
              <div className="text-xl font-semibold">
                {stats.totalGroups.toLocaleString()}
              </div>
            </div>

            <div className="space-y-1">
              <div className="text-xs uppercase text-muted-foreground">
                Негруповано
              </div>
              <div className="text-xl font-semibold">
                {stats.ungroupedKeywords.toLocaleString()} слів
              </div>
            </div>
          </CardContent>
        </Card>
      )}

      {/* STEP 3: результати (групи + вміст) */}
      {clusters.length > 0 && (
        <Card>
          <CardContent className="p-4 space-y-4">
            <h2 className="text-xl font-semibold">
              Step 3: Результати кластеризації
            </h2>

            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              {/* Ліва колонка — список груп */}
              <div className="border rounded-lg max-h-[500px] overflow-auto">
                <div className="p-3 border-b text-sm font-semibold">
                  Групи слів ({clusters.length})
                </div>
                <div className="divide-y">
                  {clusters.map((c, i) => (
                    <button
                      key={c.id}
                      type="button"
                      onClick={() => setSelectedClusterId(c.id)}
                      className={
                        "w-full text-left px-3 py-2 flex items-center justify-between hover:bg-muted " +
                        (c.id === selectedClusterId ? "bg-muted" : "")
                      }
                    >
                      <div>
                        <div className="font-medium">
                          {i + 1}. {c.name}
                        </div>
                        <div className="text-xs text-muted-foreground">
                          {c.metrics.keywordCount} слів
                        </div>
                      </div>
                      <div className="text-xs bg-blue-100 text-blue-800 rounded-full px-2 py-0.5">
                        {c.metrics.totalVolume.toLocaleString()}
                      </div>
                    </button>
                  ))}
                </div>
              </div>

              {/* Права колонка — вміст вибраної групи */}
              <div className="border rounded-lg max-h-[500px] overflow-auto">
                <div className="p-3 border-b flex items-center justify-between">
                  <div className="font-semibold text-sm">
                    Вміст групи:{" "}
                    {selectedCluster ? selectedCluster.name : "—"}
                  </div>
                  {selectedCluster && (
                    <div className="text-xs text-muted-foreground">
                      {selectedCluster.metrics.keywordCount} слів ·{" "}
                      {selectedCluster.metrics.totalVolume.toLocaleString()}{" "}
                      частота
                    </div>
                  )}
                </div>

                {selectedCluster ? (
                  <Table>
                    <TableHeader>
                      <TableRow>
                        <TableHead>Ключове слово</TableHead>
                        <TableHead className="w-[120px] text-right">
                          Частота
                        </TableHead>
                      </TableRow>
                    </TableHeader>
                    <TableBody>
                      {selectedCluster.keywords.map((k) => (
                        <TableRow key={k.keyword}>
                          <TableCell>{k.keyword}</TableCell>
                          <TableCell className="text-right">
                            {k.volume.toLocaleString()}
                          </TableCell>
                        </TableRow>
                      ))}
                    </TableBody>
                  </Table>
                ) : (
                  <div className="p-4 text-sm text-muted-foreground">
                    Вибери групу зліва, щоб побачити її вміст.
                  </div>
                )}
              </div>
            </div>
          </CardContent>
        </Card>
      )}
    </div>
  );
}
