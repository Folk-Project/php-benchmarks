# PHP App Runner Benchmarks

Сравнение Folk / Swoole / FrankenPHP / RoadRunner на одинаковых PHP-приложениях.

## Сценарии

| Сценарий | Эндпоинт | Что измеряет |
|---|---|---|
| `ping` | `GET /ping` | Чистый overhead раннера |
| `cpu` | `GET /bench/cpu` | bcrypt(cost=4) — CPU-bound |
| `io` | `GET /bench/io` | usleep(10ms) — модель конкурентности |

## Быстрый старт

```bash
# Один фреймворк, один раннер, один сценарий
./bench.sh symfony folk ping

# Все раннеры для Symfony
./bench.sh symfony

# Всё (займёт время)
./bench.sh

# С кастомными параметрами
WORKERS=8 BENCH_CPUS=4 BENCH_MEMORY=1g VUS=100 DURATION=60s ./bench.sh symfony folk
```

## Параметры

| Переменная | По умолчанию | Описание |
|---|---|---|
| `WORKERS` | 4 | Кол-во воркеров в раннере |
| `BENCH_CPUS` | 2 | Лимит CPU для контейнера |
| `BENCH_MEMORY` | 512m | Лимит памяти |
| `VUS` | 50 | Виртуальных пользователей k6 |
| `DURATION` | 30s | Длительность теста |

## Структура

```
apps/           — PHP-приложения (общий код, без runner-специфики)
runners/        — Dockerfile + конфиги для каждого раннера
bench/
  scenarios/    — k6 JS-скрипты
  results/      — JSON-результаты (gitignored)
bench.sh        — Главный скрипт запуска
```

## Фреймворки / раннеры

| | Folk | Swoole | FrankenPHP | RoadRunner |
|---|---|---|---|---|
| Symfony | WIP | WIP | WIP | WIP |
| Laravel | TODO | TODO | TODO | TODO |
| Spiral | TODO | TODO | TODO | TODO |
| Yii3 | TODO | TODO | TODO | TODO |
