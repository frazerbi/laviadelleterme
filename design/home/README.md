# Home: sezioni da importare

Template Elementor (tipo Contenitore) che usano le classi di `features/ui/card.scss`, quindi serve prima il tema 2.5.0.

- `prenota-o-regala.json`: i due riquadri sotto la testata (nel Figma "Due porte"), anche per Chi siamo.
- `destinazioni.json`: titolo e tre card delle strutture, con luogo, chiusure, età minima e link al form.

Si importano a mano: Template → Template salvati → Importa template, poi nella pagina icona cartella → Template →
Inserisci. I link sono senza dominio. Le foto puntano alla produzione. I prezzi sono il tag dinamico "Prezzo prodotto" del
serale (109134), il più basso: se un altro ingresso costa meno va cambiato lì. "Prenota a …" apre il form senza struttura
già scelta: diventerà `?struttura=…` quando il form la leggerà.
