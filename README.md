# hgabka/ai-bundle

Nyelvi modell kliensek (Claude, OpenAI) Symfonyhoz és a hgabka bundle-ökhöz. Szöveg és kép is küldhető.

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

Üres kulcsú kliens nem használható. A kliensek közös beállítása még: `base_url`, `timeout`.

## Használat

```php
public function __construct(private AiClientProvider $ai) {}

$answer = $this->ai->getDefault()?->complete(new AiRequest('Foglald össze: ' . $text, system: 'Magyarul válaszolj.'));
```

Képhez `images: [new AiImage($bytes, 'image/jpeg')]`, JSON válaszhoz `json: true` (a promptnak is kérnie kell). Hiba esetén `AiException`. Saját kliens: az `AiClientInterface` megvalósítása, automatikusan bekerül.

## Alt szöveg javaslat

Ha a `hgabka/media-bundle` (^8.17) telepítve van, a média szerkesztőjében „Javaslat” gomb jelenik meg a képek alt szövege mellett. A kép ilyenkor a szolgáltatóhoz kerül (védett média nem). A `tasks.alt_text.client`-ben megadott, de nem használható kliens helyett nem megy máshova a kép: nincs gomb.
