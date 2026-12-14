# SecuZorg Group — Design system (MASTER)

Bron: ui-ux-pro-max (handmatig opgebouwd, geen Python op deze pc). Productrijen: *Insurance Platform* (Trust Blue + neutraal, trust signals) en *Healthcare* (kalm blauw + zorggroen, toegankelijkheid verplicht). Font pairing: *Corporate Trust* (#16).

## Merk & gevoel
Zorgbeveiliging: **rustig, betrouwbaar, menselijk**. Geen "bewaker met zonnebril"-stoerheid, maar kalmte en structuur. Beveiliging die je in een verpleeghuis durft neer te zetten.

## Kleuren
| Token | Hex | Gebruik |
|---|---|---|
| `ink` 950 | `#071426` | Donkere secties, hero, footer |
| `ink` 900 | `#0B1F3A` | Koppen, primaire tekst |
| `ink` 600 | `#3E5068` | Bodytekst |
| `ink` 400 | `#7A8BA3` | Hulptekst (alleen ≥ 14px) |
| `brand` 600 | `#1D5EAB` | SecuZorg-blauw: knoppen, links, actief |
| `brand` 700 | `#174C8C` | Hover |
| `brand` 50 | `#EEF4FB` | Zachte vlakken |
| `sky` 400 | `#2EA3F2` | Accent, focus-ring, details op donker (niet voor tekst op wit) |
| `care` 600 | `#0F8A6B` | "Nu in dienst", succes, zorg-accent |
| `amber` 700 | `#B45309` | Concept / waarschuwing |
| `danger` 700 | `#B42318` | Fout, verwijderen |
| `paper` | `#F5F7FA` | Achtergrond portaal |

Contrast: alle tekstcombinaties ≥ 4.5:1 (ink-600 op wit 8.1:1, brand-600 op wit 6.2:1).

## Typografie
- **Koppen:** Lexend Variable (600/700), tracking -0.02em, ontworpen voor leesbaarheid.
- **Body / UI / cijfers:** Source Sans 3 Variable (400/600), `tabular-nums` voor tijden, uren en bedragen.
- Zelf gehost via @fontsource (geen Google Fonts → geen IP-doorgifte, AVG).
- Schaal: 14 / 16 / 18 / 20 / 24 / 30 / 40 / 56.

## Ruimte & vorm
- 4px-basis; secties 96px (desktop) / 64px (mobiel).
- Radius: 10px (inputs, knoppen), 16px (kaarten), 24px (grote panelen).
- Schaduw: alleen subtiel (`0 1px 2px rgb(11 31 58 / .06), 0 8px 24px -12px rgb(11 31 58 / .12)`).

## Componenten
- **Knop primair:** brand-600, wit, 44px hoog, focus-ring sky-400 2px offset.
- **Knop secundair:** wit, rand ink-200, tekst ink-900.
- **Kaart:** wit, rand ink-100, radius 16.
- **Badge:** pill, 12px, semibold; kleuren care (in dienst), amber (concept), brand (gepubliceerd), ink (inactief).
- **Locatiekleuren** (rooster): blue, green, amber, violet, rose, slate — vaste set, nooit vrije CSS uit de database.

## Iconen
Eigen inline SVG, 1.75px lijn, 20/24px. Geen emoji als icoon.

## Anti-patterns (niet doen)
- Geen stockfoto's van bewakers met armen over elkaar of zwarte "security"-esthetiek.
- Geen verzonnen cijfers, reviews of klantlogo's.
- Geen neumorphism / glassmorphism (slecht contrast, onrustig).
- Geen auto-rotating carousels.
- Geen kleur als enige informatiedrager (altijd tekst/label erbij).
- Geen tekst onder 14px voor gegevens; geen grijs-op-grijs.
- Geen Google Fonts / externe trackers (AVG + CSP).
