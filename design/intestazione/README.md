# Header

Template Elementor (tipo Header) dell'header del Figma: `Menù`, `Header mobile` e `Menu mobile`. Serve prima il tema
2.9.2: lo stile sta in `features/intestazione/`, agganciato alle classi `intestazione…` scritte nei widget.

## Metterlo online

Stato al 2026-12-16: online su staging2, **in produzione si va dopo l'ok del cliente**.

1. GitHub → Actions → "Deploy in produzione": prima con "Solo prova", per leggere l'elenco dei file, poi senza.
2. Template → Template salvati → Importa template → `template-intestazione.json`. Va pubblicato come template a sé,
   **senza incollarlo dentro "Menu_Ita"** (su staging2 è successo, e il vecchio header lì è rimasto solo nelle revisioni).
3. Template → Theme Builder → Header: togliere la condizione "Tutto il sito" a "Menu_Ita" e darla a "Header 2026".
   Per tornare indietro basta ridargliela.
4. Elementor → Strumenti → Rigenera file e dati, poi svuotare la cache di SiteGround.
5. Entrare con un account e aprire la stessa pagina in una finestra anonima: le iniziali non devono comparire. Su
   staging2 questa prova non dice nulla, perché lì la cache delle pagine è spenta.

Le voci vengono dai menu WordPress "Main Menu SX" e "Main Menu DX" (Aspetto → Menu), sia su desktop sia nel menu
mobile. Etichette e ordine restano quelli del sito, anche dove il Figma è diverso (deciso il 2026-12-16).

Nell'editor il menu mobile si vede sempre, sotto la barra, per poterlo modificare; sul sito lo apre "Menu", fino a 1024px.
