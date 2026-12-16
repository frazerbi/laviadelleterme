# Header

Template Elementor (tipo Header) dell'header del Figma: `Menù`, `Header mobile` e `Menu mobile`. Serve prima il tema
2.9.2: lo stile sta in `features/intestazione/`, agganciato alle classi `intestazione…` scritte nei widget.

## Metterlo online

1. Template → Template salvati → Importa template → `template-intestazione.json`.
2. Template → Theme Builder → Header: togliere la condizione "Tutto il sito" a "Menu_Ita" e darla a "Header 2026".
   Il vecchio va tenuto finché il nuovo non è stato provato: per tornare indietro basta ridargli la condizione.
3. Elementor → Strumenti → Rigenera file e dati, poi svuotare la cache di SiteGround.

Le voci vengono dai menu WordPress "Main Menu SX" e "Main Menu DX" (Aspetto → Menu), sia su desktop sia nel menu
mobile. "Shop" diventa "Regala" (deciso il 2026-12-16).
Per avere i testi del Figma: "Chi siamo", "Monterosa SPA", e le strutture nell'ordine Genova, Monterosa,
Saint-Vincent.

Nell'editor il menu mobile si vede sempre, sotto la barra, per poterlo modificare; sul sito lo apre "Menu", fino a 1024px.
