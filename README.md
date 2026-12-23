# hgabka/ai-bundle

Nyelvi modell kliensek (Claude, OpenAI) Symfonyhoz és a hgabka bundle-ökhöz. Szöveg, kép és dokumentum is küldhető, a válasz JSON sémához köthető.

| Ki használja | Mire |
|---|---|
| ez a bundle + `hgabka/media-bundle` | alt szöveg javaslat a képekhez |
| `hgabka/auto-translation-bundle` (^8.7) | a beállított modellek fordítónak is választhatók |
| a projekt saját kódja | bármire, az `AiClientProvider`-en át |

A fordítószolgáltatások (DeepL, Google) nem nyelvi modellek, ezért nem itt vannak, hanem az `auto-translation-bundle`-ben.

## Telepítés

Önállóan is használható: PHP 8.4 és Symfony 7.3 vagy 8 kell hozzá, más hgabka csomag nem (a `media-bundle` csak az alt szöveg javaslathoz). A csomag a GitHubról települ, ezért a projekt `composer.json`-jában meg kell adni a tárolót:

```json
"repositories": [
    { "type": "vcs", "url": "https://github.com/hgabka/ai-bundle.git", "no-api": true }
]
```

```bash
composer require hgabka/ai-bundle
```

`config/bundles.php`: `Hgabka\AiBundle\HgabkaAiBundle::class => ['all' => true],`

```yaml
# config/packages/hgabka_ai.yaml
hgabka_ai:
    default_client: claude            # elhagyható: az első beállított
    clients:
        claude:
            api_key: '%env(ANTHROPIC_API_KEY)%'
            # model: claude-haiku-5-5
        openai:
            api_key: '%env(OPENAI_API_KEY)%'
            model: '...'              # kötelező
    tasks:
        alt_text:
            # client: openai
            # instructions: 'Rövid, tárgyszerű megfogalmazás.'
```

| Beállítás | Kliens | Leírás |
|---|---|---|
| `api_key` | mind | kötelező; ha a környezeti változó üres, a kliens nem használható (nem hiba) |
| `model` | mind | Claude: alapból `claude-haiku-5-5`; OpenAI: kötelező, képekhez képet fogadó modell |
| `max_tokens` | Claude | a válasz legnagyobb hossza (alapból 8192) |
| `base_url` | mind | proxy vagy kompatibilis szolgáltatás címe (OpenAI-nál egy végpont teljes címe is lehet) |
| `timeout` | mind | másodperc adat nélkül (alapból 120) |
| `max_duration` | mind | a teljes kérés felső korlátja másodpercben |

Csak a megadott kliensek léteznek. A `default_client` nélkül, vagy ha az nem használható, az alapértelmezett az első használható.

A feladatok (`tasks`) kliensválasztása ennél szigorúbb: ha egy feladathoz meg van adva kliens, és az nem használható, a feladat nem elérhető, az adat nem megy másik szolgáltatóhoz.

## Használat

Az `AiClientProvider`-től kérhető kliens:

| Metódus | Mit ad |
|---|---|
| `getDefault()` | a `default_client`, különben az első használható; `null`, ha nincs ilyen |
| `get('openai')` | a megnevezett klienst; `AiException`, ha nem használható |
| `forTask($beallitas)` | egy feladat kliensét: a megadottat, ha van megadva (mást nem tesz a helyére), különben az alapértelmezettet |
| `all()`, `registered()` | a használható, illetve az összes beállított klienst |

```php
public function __construct(private AiClientProvider $ai) {}

$answer = $this->ai->getDefault()?->complete(new AiRequest('Foglald össze: ' . $text, system: 'Magyarul válaszolj.'));
```

```php
use Hgabka\AiBundle\Client\AiImage;
use Hgabka\AiBundle\Client\AiRequest;

$request = new AiRequest(
    prompt: 'Mit látsz a képen? Válaszolj JSON-ban: {"items": [...]}',
    system: 'Röviden válaszolj.',
    images: [new AiImage($bytes, 'image/jpeg')],   // jpeg, png, gif vagy webp
    json: true,                                    // OpenAI-nál JSON mód; a promptnak is kérnie kell
    model: 'claude-sonnet-5-6',                    // elhagyható: a beállítottól eltérő modell
);
```

### Dokumentumok és sémás válasz

```php
use Hgabka\AiBundle\Client\AiFile;

$answer = $client->complete(new AiRequest(
    prompt: $adText,
    system: 'Értékeld a csatolt önéletrajzot a hirdetés alapján.',
    files: [new AiFile($bytes, 'application/pdf', 'cv.pdf')],
    schema: [                                  // a válasz JSON sémája, a szolgáltató be is tartatja
        'type' => 'object',
        'properties' => ['score' => ['type' => 'string']],
        'required' => ['score'],
        'additionalProperties' => false,
    ],
));
```

| | OpenAI | Claude |
|---|---|---|
| PDF | igen | igen |
| Word, PowerPoint | igen | nem (`AiFailure::Unsupported`) |
| sima szöveg | igen | igen |

Az OpenAI a fájlos kéréseket a Responses API-ra küldi, a többit a Chat Completionsre (ezt ismerik a kompatibilis szolgáltatások is).

### Hibák

Minden hiba `AiException`. A `reason` (`AiFailure`) mondja meg, mi történt, a `detail` a szolgáltató saját üzenete, az `errorCode` a hibakódja, a `getCode()` a HTTP státusz (csak `Rejected` esetén).

| `AiFailure` | Jelentése | Újrapróbálni? |
|---|---|---|
| `NotConfigured` | nincs kulccsal rendelkező kliens | a beállítás után |
| `Unreachable` | a kérés nem jutott el | igen |
| `Rejected` | a szolgáltató hibát adott | a státusztól függ: 429 és 5xx átmeneti, 400, 413, 415, 422 jellemzően a kérés hibája |
| `Refused` | a modell nem akart válaszolni | nem |
| `Unsupported` | a kliens nem küld ilyen fájlt | nem |
| `BadAnswer` | levágott, üres vagy olvashatatlan válasz | megpróbálható |

### Saját kliens

Az `AiClientInterface` megvalósítása, automatikusan bekerül, és fordítónak is választható.

## Alt szöveg javaslat

Ha a `hgabka/media-bundle` (^8.17) telepítve van, a média szerkesztőjében „Javaslat” gomb jelenik meg a képek alt szövege mellett. A kép ilyenkor a szolgáltatóhoz kerül (védett média nem). A `tasks.alt_text.client`-ben megadott, de nem használható kliens helyett nem megy máshova a kép: nincs gomb.

A javaslat a mezőbe kerül, menteni a szerkesztőnek kell. Feltételei: a kép a Képek mappa (`imageroot`) alatt van, nem védett, jpeg/png/gif/webp, és van használható kliens. A kép kicsinyítve megy ki (hosszabb oldala legfeljebb 1024 px). Ha már volt `hgabka/auto-translation-bundle` a projektben, az legalább 8.7.0 legyen (a korábbi saját megvalósítást adott ugyanerre).

## Költség

A szolgáltatók token alapján számláznak, minden javaslat és fordítás egy kérés (vagy több, hosszú szövegnél).

## Változások

### 8.1.0
- Dokumentumok (`AiFile`) és sémás válasz (`AiRequest::$schema`), `max_duration` beállítás.
- Az `AiException` megmondja az okot (`reason`, `detail`, `errorCode`).
- A hibamezőt tartalmazó sikeres válasz és az OpenAI elutasítása is kivétel.
