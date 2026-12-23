# hgabka/ai-bundle

Nyelvi modell kliensek (Claude, OpenAI) Symfonyhoz és a hgabka bundle-ökhöz. Szöveg és kép is küldhető.

| Ki használja | Mire |
|---|---|
| ez a bundle + `hgabka/media-bundle` | alt szöveg javaslat a képekhez |
| `hgabka/auto-translation-bundle` (^8.7) | a beállított modellek fordítónak is választhatók |
| a projekt saját kódja | bármire, az `AiClientProvider`-en át |

A fordítószolgáltatások (DeepL, Google) nem nyelvi modellek, ezért nem itt vannak, hanem az `auto-translation-bundle`-ben.

## Telepítés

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
| `base_url` | mind | proxy vagy kompatibilis szolgáltatás címe |
| `timeout` | mind | másodperc (alapból 120) |

Csak a megadott kliensek léteznek. A `default_client` nélkül, vagy ha az nem használható, az alapértelmezett az első használható.

A feladatok (`tasks`) kliensválasztása ennél szigorúbb: ha egy feladathoz meg van adva kliens, és az nem használható, a feladat nem elérhető, az adat nem megy másik szolgáltatóhoz.

## Használat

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

- **`AiClientProvider`:** `get($név)`, `getDefault()`, `forTask($választott)`, `all()` (a használhatók), `registered()` (mind).
- **Hibák:** `AiException` (nem elérhető, hibakód, elutasított, levágott vagy üres válasz).
- **Saját kliens:** az `AiClientInterface` megvalósítása, automatikusan bekerül, és fordítónak is választható.

## Alt szöveg javaslat

Ha a `hgabka/media-bundle` (^8.17) telepítve van, a média szerkesztőjében „Javaslat” gomb jelenik meg a képek alt szövege mellett. A kép ilyenkor a szolgáltatóhoz kerül (védett média nem). A `tasks.alt_text.client`-ben megadott, de nem használható kliens helyett nem megy máshova a kép: nincs gomb.

A javaslat a mezőbe kerül, menteni a szerkesztőnek kell. Feltételei: a kép a Képek mappa (`imageroot`) alatt van, nem védett, jpeg/png/gif/webp, és van használható kliens. A kép kicsinyítve megy ki (hosszabb oldala legfeljebb 1024 px). Ha már volt `hgabka/auto-translation-bundle` a projektben, az legalább 8.7.0 legyen (a korábbi saját megvalósítást adott ugyanerre).

## Költség

A szolgáltatók token alapján számláznak, minden javaslat és fordítás egy kérés (vagy több, hosszú szövegnél).
