# VOC Cluster Desk

VOC Cluster Desk is a small Laravel 13 + Vue 3 product demo that turns fictional Harbor Desk customer comments into a readable set of themes. It uses deterministic TF-IDF vectors and greedy cosine-similarity assignment; optional Gemini labels make a cluster easier to scan without affecting how comments are grouped.

## Architecture

```mermaid
flowchart LR
    C[Comments] --> T[TF-IDF vectors]
    T --> G[Greedy cosine clustering]
    G --> H[Theme groups + examples]
    H --> U[Vue theme desk]
    H -. optional label .-> L[LlmClient]
    L --> F[FakeLlmClient · no key / tests]
    L --> M[Gemini · GEMINI_API_KEY]
```

Clustering is local and repeatable: the app tokenizes each comment, computes TF-IDF weights, normalizes each vector, then assigns each comment to its nearest existing centroid when cosine similarity clears the threshold. Otherwise it starts a new theme. Each theme keeps its size and up to three example IDs. The LLM interface is only used to name a theme from member comments; an API failure falls back to a local label and never interrupts the desk.

## Run locally (no API key needed)

Requirements: PHP 8.3+, Composer, Node 22+, and npm.

```bash
composer setup
php artisan db:seed
composer dev
```

Open the Laravel URL printed by `composer dev` (normally `http://127.0.0.1:8000`). The default SQLite setup works without Redis, external services, or credentials. A blank `GEMINI_API_KEY` uses the deterministic `FakeLlmClient` for the **Name theme** action.

To use optional Gemini naming, set `GEMINI_API_KEY` in `.env` and restart the app. Only the label action makes an external call; it has a 12-second timeout and safely falls back when the request fails. TF-IDF clustering never calls an LLM.

## Demo data

`php artisan db:seed` creates 12 fictional comments across shipping, billing, and product quality, then runs the clusterer so the dashboard is populated on first visit. No login is required. The sample contains no real customers or customer data.

## Tests

```bash
php artisan test
vendor/bin/phpstan analyse --memory-limit=512M
npm run check
npm run types:check
npm run build
```

Pest verifies that shipping-like comments share a theme while billing feedback separates, that the fake labeler is bound without an API key, that guests can run clustering, and that theme naming works through the fake. The tests exercise the real TF-IDF path against SQLite rather than mocking the clusterer.

## Stack

- Laravel 13 / PHP 8.3+
- Vue 3, Inertia, TypeScript, Tailwind CSS
- SQLite for the demo database
- Deterministic TF-IDF + cosine similarity for grouping
- `LlmClient` abstraction with fake and optional Gemini implementations for labels
