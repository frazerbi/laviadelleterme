# Footer "Indice chiaro"

Template Elementor (tipo Footer) del disegno Figma `Footer` (`29:231`) e `Footer mobile` (`4067:704`). L'aspetto sta nel
tema, in `scss/features/global/footer.scss`, sulle classi `piede*` già scritte nel template. **Serve prima il tema 2.9.0.**

## Metterlo online

1. Template → Template salvati → Importa template → `template-footer.json`.
2. Template → Generatore di temi → Footer → "Footer_ITA" (91) → Condizioni di visualizzazione: togliere "Intero sito".
3. Sul nuovo "Footer – Indice chiaro": Condizioni → Includi → Intero sito, poi salvare.
4. Elementor → Strumenti → Rigenera file e dati, e svuotare la cache di SiteGround.

Per tornare indietro basta rimettere la condizione sul vecchio: non va cancellato subito.

## Modificarlo

- Testi e link si cambiano nell'editor. I link del sito sono senza dominio, quindi valgono in ogni ambiente.
- Il logo è il tag dinamico "Logo del sito".
- L'anno è il tag dinamico "Data e ora correnti", quindi si aggiorna da solo. Il resto della riga della società sta nelle
  impostazioni del tag, Avanzate → Prima / Dopo.
