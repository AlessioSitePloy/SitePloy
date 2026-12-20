---
name: SitePloy
description: Automazioni n8n, siti e web app su misura, presentati come un'officina accesa nel buio.
colors:
  arancio-brace: "#f97316"
  brace-profonda: "#ea580c"
  brace-chiara: "#fb923c"
  nero-carbone: "#0c0a09"
  carbone-velato: "#110f0e"
  pietra-scura: "#1c1917"
  pietra-media: "#262321"
  bianco-calce: "#fafaf9"
  grigio-cenere: "#a8a29e"
  grigio-fumo: "#8a837d"
  verde-completato: "#22c55e"
  rosso-avviso: "#f87171"
typography:
  display:
    fontFamily: "JetBrains Mono, ui-monospace, Cascadia Code, monospace"
    fontSize: "clamp(2rem, 4.4vw, 3.1rem)"
    fontWeight: 700
    lineHeight: 1.12
    letterSpacing: "-0.04em"
  headline:
    fontFamily: "JetBrains Mono, ui-monospace, Cascadia Code, monospace"
    fontSize: "clamp(1.6rem, 3vw, 2.25rem)"
    fontWeight: 700
    lineHeight: 1.12
    letterSpacing: "-0.04em"
  title:
    fontFamily: "JetBrains Mono, ui-monospace, Cascadia Code, monospace"
    fontSize: "1.15rem"
    fontWeight: 600
    lineHeight: 1.12
    letterSpacing: "-0.02em"
  body:
    fontFamily: "IBM Plex Sans, system-ui, -apple-system, Segoe UI, sans-serif"
    fontSize: "17px"
    fontWeight: 400
    lineHeight: 1.65
  lead:
    fontFamily: "IBM Plex Sans, system-ui, -apple-system, Segoe UI, sans-serif"
    fontSize: "1.15rem"
    fontWeight: 400
    lineHeight: 1.65
  label:
    fontFamily: "JetBrains Mono, ui-monospace, Cascadia Code, monospace"
    fontSize: "0.78rem"
    fontWeight: 500
    letterSpacing: "0.14em"
rounded:
  sm: "12px"
  md: "20px"
  lg: "28px"
  pill: "999px"
spacing:
  gap: "16px"
  gutter: "20px"
  card: "32px"
  section-mobile: "72px"
  section-tablet: "88px"
  section: "112px"
components:
  button-primary:
    backgroundColor: "{colors.arancio-brace}"
    textColor: "{colors.nero-carbone}"
    rounded: "{rounded.sm}"
    padding: "0 24px"
    height: "48px"
  button-primary-hover:
    backgroundColor: "{colors.brace-chiara}"
    textColor: "{colors.nero-carbone}"
  button-ghost:
    backgroundColor: "transparent"
    textColor: "{colors.bianco-calce}"
    rounded: "{rounded.sm}"
    padding: "0 24px"
    height: "48px"
  button-ghost-hover:
    textColor: "{colors.arancio-brace}"
  card:
    backgroundColor: "{colors.pietra-scura}"
    rounded: "{rounded.md}"
    padding: "32px"
  input:
    backgroundColor: "{colors.nero-carbone}"
    textColor: "{colors.bianco-calce}"
    rounded: "{rounded.sm}"
    padding: "12px 14px"
    height: "48px"
  chip:
    backgroundColor: "{colors.pietra-scura}"
    textColor: "{colors.bianco-calce}"
    typography: "{typography.label}"
    rounded: "{rounded.pill}"
    padding: "10px 16px"
  nav-link:
    textColor: "{colors.grigio-cenere}"
    rounded: "{rounded.pill}"
    padding: "0 16px"
    height: "40px"
  nav-link-active:
    backgroundColor: "{colors.pietra-media}"
    textColor: "{colors.bianco-calce}"
---

# Design System: SitePloy

## Overview

**Creative North Star: "L'officina accesa"**

SitePloy è un laboratorio nel buio con la fiamma accesa: si vede chi lavora e cosa sta costruendo. Il fondo è un nero caldo, con una punta di marrone e mai di blu, e una sola luce arancione indica dove guardare e cosa fare. I titoli in monospace e i finti workflow e blocchi di codice mostrano il lavoro in corso: sono strumenti sul banco, non decorazione da sviluppatori.

La densità è media e ordinata. Le sezioni sono ampie, i contenuti stanno in card scure dai bordi sottili disposte in griglie bento, e i pannelli tecnici sono illustrazioni di ciò che verrà consegnato. La luce è la firma del sistema, ma compare solo in pochi punti scelti. Tutto il resto è piatto e tonale.

Il sistema deve restare leggibile per una PMI. Il tono tecnico dà credibilità solo finché non esclude chi non è tecnico. Non deve mai sembrare un template SaaS né un ambiente tecnico ostile.

**Key Characteristics:**
- Fondo quasi nero e caldo, superfici in pietra scura, un solo accento arancione.
- Titoli, etichette e numeri in JetBrains Mono; testo corrente in IBM Plex Sans.
- Card con bordi sottili, angoli morbidi, griglie bento.
- Pannelli tecnici (workflow, codice) come illustrazioni del servizio.
- Luce rara: shader nell'hero, bagliore delle card al passaggio del mouse, banda finale.
- Movimento breve e rapido, sempre disattivato con riduzione del movimento attiva.

## Colors

Una brace arancione su nero caldo: tutti i neutri appartengono alla famiglia della pietra calda, e l'arancione è l'unica voce colorata.

### Primary
- **Arancio Brace**: azioni principali, parole evidenziate nei titoli, nodi del processo, link con freccia, icone delle card, focus da tastiera. È il punto in cui guardare.
- **Brace Profonda**: la parte scura dei gradienti e lo stato più intenso dell'accento.
- **Brace Chiara**: hover del bottone principale e la parte chiara dei gradienti.

### Neutral
- **Nero Carbone**: fondo della pagina, interno dei campi e dei blocchi di codice, testo sui bottoni arancioni.
- **Carbone Velato**: fasce alternate tra sezioni e footer, appena più chiari del fondo.
- **Pietra Scura**: card, pannelli, contenitore della navigazione e chip.
- **Pietra Media**: barre dei pannelli e link attivo della navigazione.
- **Bianco Calce**: testo principale e titoli.
- **Grigio Cenere**: testo secondario, introduzioni, descrizioni nelle card, link di navigazione non attivi.
- **Grigio Fumo**: placeholder e commenti nei blocchi di codice.
- **Bordi**: bianco all'8% di opacità per i bordi normali e al 16% per quelli più evidenti. I bordi sono trasparenti, non colori pieni, così si fondono con qualsiasi superficie.

### Colori di stato
- **Verde Completato**: solo per esiti riusciti: passi del workflow completati, punto "disponibile", conferma del modulo.
- **Rosso Avviso**: solo per errori di validazione e messaggi di errore del modulo.

### Named Rules
**The Una Brace Rule.** L'arancione è l'unico colore d'accento. Nessun secondo colore di brand: verde e rosso servono solo a comunicare uno stato.

**The Calore Rule.** Ogni neutro resta nella famiglia della pietra calda. Un grigio freddo o un navy rompe l'officina.

## Typography

**Display Font:** JetBrains Mono (con ui-monospace, Cascadia Code, monospace)
**Body Font:** IBM Plex Sans (con system-ui, -apple-system, Segoe UI, sans-serif)
**Label/Mono Font:** JetBrains Mono

**Character:** il monospace dei titoli porta la precisione del banco da lavoro, mentre Plex Sans rende il testo caldo e facile da leggere. La spaziatura stretta dei titoli li rende compatti e sicuri.

### Hierarchy
- **Display** (700, clamp 2–3.1rem, interlinea 1.12, spaziatura -0.04em): un solo titolo per pagina, nell'hero. La parola chiave è in Arancio Brace.
- **Headline** (700, clamp 1.6–2.25rem, interlinea 1.12): titoli di sezione, larghezza massima della testata 680px.
- **Title** (600, 1.15rem, spaziatura -0.02em): titoli di card, passi e voci.
- **Body** (400, 17px su desktop e 16px su mobile, interlinea 1.65): testo corrente.
- **Lead** (400, 1.15rem, Grigio Cenere, larghezza massima 620px): introduzione sotto i titoli di pagina e di sezione.
- **Label** (500, 0.75–0.78rem, spaziatura 0.1–0.14em, maiuscolo): intestazioni del footer, etichette dei dati nella pagina Contatti, unità del conto alla rovescia. Mai sopra un titolo.

### Named Rules
**The Titolo-Basta Rule.** Nessuna etichetta, occhiello o badge sopra i titoli: il titolo regge la sezione da solo.

**The Mono-Parla-Per-Primo Rule.** Il monospace serve per titoli, etichette, numeri, chip e pannelli tecnici. Paragrafi e campi del modulo restano sempre in Plex Sans.

**The Numeri-Allineati Rule.** I numeri che cambiano, come il conto alla rovescia, usano cifre a larghezza fissa.

## Layout

- **Contenitore:** larghezza massima 1160px con margini laterali di 20px. La variante stretta, 820px, serve per i contenuti da leggere.
- **Sezioni:** spazio verticale di 112px su desktop, 88px sotto 960px e 72px sotto 760px. Le fasce alternate usano Carbone Velato con bordi sopra e sotto.
- **Griglie bento:** distanza di 16px tra gli elementi. Con quattro elementi su tre colonne, il primo e l'ultimo occupano due colonne. Sotto 960px le griglie passano a due colonne, sotto 760px a una.
- **Hero:** due colonne con proporzione 1.15:0.85 e 64px di distanza, testo a sinistra e pannello workflow a destra. Diventano una colonna sotto 960px.
- **Pagine divise:** Chi sono e Contatti usano due colonne in proporzione 0.8:1.2, impilate sotto 960px.
- **Punti di rottura:** 960px (tablet), 760px (mobile, menu a scomparsa), 560px (conto alla rovescia su due colonne).
- **Aree toccabili:** almeno 44px per ogni elemento interattivo e 48px per bottoni e campi.

## Elevation & Depth

La profondità nasce da strati tonali e bordi trasparenti, non dalle ombre. Il fondo è Nero Carbone, le card sono in Pietra Scura e gli elementi interni in Pietra Media. Le ombre sono quasi assenti: un'ombra lunga sotto il pannello workflow dell'hero e un sottile riflesso interno sui blocchi di codice. Il vetro sfocato compare solo dove un elemento sta sopra lo shader o scorre sui contenuti: header fisso, pannello workflow nell'hero, caselle del conto alla rovescia.

### Shadow Vocabulary
- **Sospensione del pannello** (`box-shadow: 0 40px 100px -40px rgba(0, 0, 0, .9)`): solo per il pannello workflow dell'hero.
- **Riflesso del codice** (`box-shadow: inset 0 1px 0 rgba(255, 255, 255, .04)`): bordo superiore dei blocchi di codice.
- **Anello di focus dei campi** (`box-shadow: 0 0 0 4px rgba(249, 115, 22, .18)`): campo attivo, insieme al bordo Arancio Brace.

### Named Rules
**The Luce-Rara Rule.** La luce è la firma, quindi deve restare rara. Compare solo in tre punti: lo shader animato dell'hero (Home e pagina di lancio), il bagliore che segue il mouse sulle card (assente su touch) e la luce arancione della banda finale. Un nuovo elemento non riceve glow per abitudine.

**The Piatto-a-Riposo Rule.** A riposo le superfici sono piatte. Il passaggio del mouse cambia il bordo o il colore, non solleva l'elemento.

## Shapes

Gli angoli sono morbidi ma decisi, su quattro livelli: 12px per bottoni, campi, FAQ e blocchi di codice; 20px per card e pannelli; 28px per la banda finale; pillola per navigazione e chip. Le icone funzionali (workflow, contatti) stanno in riquadri di 32–44px con angoli di 10–12px e fondo arancione al 12%; un titolo non ha mai un riquadro-icona sopra. I bordi sono sempre da 1px. I passi di una sequenza sono nodi circolari di 16px con bordo arancione, uniti da un binario sottile; l'ultimo nodo è pieno.

Il marchio è un riquadro Pietra Scura con la "A" aperta e il punto, in gradiente da Brace Chiara a Brace Profonda. Favicon, icone e immagine social usano gli stessi colori.

L'hero e la banda finale usano una griglia di linee sottili (56px nell'hero, 40px nella banda), sfumata con una maschera radiale: è la trama del banco da lavoro.

## Components

### Buttons
Precisi e reattivi: rispondono subito e non fanno scena.
- **Shape:** angoli da 12px, altezza 48px, oppure 44px nella versione piccola della navigazione.
- **Primary:** fondo Arancio Brace, testo Nero Carbone, peso 600, freccia a destra.
- **Hover / Focus:** il fondo passa a Brace Chiara e la freccia scorre di 3px a destra in 200ms. Alla pressione il bottone scende al 98%. Il focus da tastiera è un contorno arancione di 2px a 3px di distanza.
- **Ghost:** fondo trasparente, bordo al 16%. All'hover bordo e testo diventano arancioni.
- **Disabled / invio in corso:** opacità al 60% e cursore di attesa.

### Chips
- **Style:** monospace 0.88rem, forma a pillola, fondo Pietra Scura, bordo al 16%.
- **State:** all'hover bordo e testo diventano arancioni. Sono solo etichette, non filtri.

### Cards / Containers
- **Corner Style:** 20px.
- **Background:** Pietra Scura.
- **Shadow Strategy:** nessuna ombra (vedi Elevation & Depth).
- **Border:** 1px all'8%. All'hover diventa arancione al 35%. Su desktop compare il bagliore che segue il mouse.
- **Internal Padding:** 32px su desktop e 26px su mobile. Descrizioni in Grigio Cenere.

### Inputs / Fields
- **Style:** fondo Nero Carbone, più scuro della card che lo contiene, bordo al 16%, angoli da 12px, altezza minima 48px, etichetta sopra in peso 600.
- **Focus:** bordo Arancio Brace con anello arancione morbido di 4px.
- **Error / Disabled:** bordo ed etichetta in Rosso Avviso con anello rosso tenue. I messaggi di esito sono riquadri tinti in verde o in rosso.

### Navigation
- **Desktop:** header fisso alto 72px con vetro sfocato. I link stanno in una pillola Pietra Scura e il link attivo ha fondo Pietra Media. A destra ci sono il selettore di lingua, un quadrato monospace da 44px, e il bottone principale piccolo.
- **Mobile (sotto 760px):** pulsante menu da 44px e lista a tutta larghezza sotto l'header, con voci alte 48px. Il bottone del preventivo si nasconde.

### Pannello workflow (firma)
Una finestra finta in Pietra Scura con barra a tre pallini e nome del file in monospace. Contiene una sequenza di passi collegati da linee arancioni sfumate, ognuno con un'icona arancione e una spunta verde. I passi compaiono uno dopo l'altro, a 350ms di distanza. Il fondo mostra "zero lavoro manuale" in verde. Rappresenta la promessa di automazione ed è sempre presentato come illustrazione, non come lavoro consegnato.

### Blocco di codice (firma)
Fondo Nero Carbone, angoli da 12px, monospace 0.85rem con interlinea 1.85. Le parole chiave sono rosa, le stringhe verdi, le funzioni arancioni e i commenti in Grigio Fumo. Accompagna i blocchi della pagina Servizi.

### Sequenza del processo (firma)
Lista ordinata di passi collegati, parente del pannello workflow. Su desktop i passi stanno su una riga, ciascuno con un nodo da 16px (bordo Arancio Brace di 2px, interno Nero Carbone) unito al successivo da un binario di 2px che sfuma dall'arancione al 70% al 15%. L'ultimo nodo è pieno: il lavoro arriva a destinazione. Sotto 960px il binario diventa verticale a sinistra. Niente card e niente numeri: l'ordine lo danno la lista e il binario.

### Colonne dei valori
Per contenuti brevi e paralleli (principi, valori): colonne semplici con un filetto superiore al 16%, titolo mono e testo Grigio Cenere. Sostituiscono le file di card identiche con icona, titolo e testo.

### Punto di stato
Punto verde di 8px con alone tenue: compare solo accanto a uno stato reale, come "disponibile per nuovi progetti" o "workflow completato".

## Do's and Don'ts

### Do:
- **Do** usa Arancio Brace (#f97316) come unico accento, per azioni, evidenziazioni e nodi del processo.
- **Do** costruisci la profondità con gli strati Nero Carbone → Pietra Scura → Pietra Media e con bordi trasparenti all'8% o al 16%.
- **Do** usa JetBrains Mono per titoli ed etichette e IBM Plex Sans per tutto il testo da leggere.
- **Do** accompagna ogni elemento tecnico con testo chiaro, rivolto a chi gestisce un'impresa.
- **Do** mantieni le transizioni a 200ms con la curva `cubic-bezier(.2, .8, .2, 1)`, e le comparse a 450ms con 60ms di ritardo tra un elemento e l'altro. Ogni movimento si spegne con la riduzione del movimento attiva.
- **Do** garantisci aree toccabili di almeno 44px e il focus da tastiera arancione visibile ovunque.

### Don't:
- **Don't** aggiungere un secondo colore di brand, gradienti viola o blu, o neutri freddi: il risultato sembrerebbe un template SaaS.
- **Don't** dare glow, shader o bagliore a nuovi elementi per abitudine: la luce resta nei tre punti stabiliti.
- **Don't** riempire le pagine di card tutte uguali con icona, titolo e testo: usa colonne dei valori, la sequenza del processo o pannelli che mostrano il lavoro.
- **Don't** rendere il sito tecnico al punto da escludere una PMI: niente blocchi di codice senza spiegazione e niente gergo nei titoli.
- **Don't** presentare un pannello workflow o un blocco di codice come lavoro reale per un cliente.
- **Don't** usare ombre per sollevare le card all'hover: cambia bordo o colore.
- **Don't** mettere etichette, occhielli o badge sopra i titoli, né numeri decorativi (01, 02…) sui passi.
- **Don't** usare caratteri o emoji al posto delle icone: frecce, più e meno sono SVG disegnati con lo stesso tratto.
