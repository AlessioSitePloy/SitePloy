# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

**Pubblico principale: PMI e professionisti.** Piccole imprese e studi che perdono ore in lavoro manuale (copiare dati tra app, inviare le stesse email, compilare report) oppure hanno bisogno di un sito o di una web app. Arrivano sul sito per capire se SitePloy può risolvere il loro problema e per chiedere un preventivo.

**Pubblico secondario: agenzie** che vogliono affidare automazioni e sviluppo. Il sito deve convincere anche loro, ma le decisioni si prendono prima per le PMI.

## Product Purpose

SitePloy è lo studio freelance di sviluppo di Alessio, con sede a Torino. Realizza automazioni n8n su misura, siti web e web app. Il sito esiste per spiegare questi servizi e ottenere richieste di preventivo. Il successo è una richiesta qualificata inviata dal modulo di contatto o via email.

## Positioning

Due elementi insieme distinguono SitePloy:

- **Automazione e sito dalla stessa mano.** Chi costruisce il sito costruisce anche i flussi collegati, quindi un contatto che arriva dal sito può entrare direttamente nei processi dell'azienda.
- **Un'unica persona.** Il cliente parla direttamente con chi realizza il lavoro, senza intermediari.

## Operating Context

Il percorso pubblico è: scoperta del sito, lettura dei servizi, richiesta di preventivo. Il metodo di lavoro dichiarato ha quattro fasi: analisi, proposta, sviluppo, messa online e supporto. I prezzi non sono pubblicati: ogni progetto riceve una proposta con tempi e costi chiari.

Finché il sito non è lanciato, i visitatori vengono reindirizzati a una pagina "in arrivo" con conto alla rovescia.

## Capabilities and Constraints

- Servizi: automazioni n8n (integrazioni, gestione lead, report e notifiche, flussi con AI); siti e landing page; web app con database e area privata; messa online, dominio e manutenzione.
- Sito in HTML, CSS e JavaScript scritti a mano, senza framework né passaggio di build.
- Bilingue italiano/inglese: tutti i testi passano da `public/assets/js/i18n.js`.
- Modulo di contatto in PHP con MySQL. Il consenso GDPR viene registrato e il captcha è Cloudflare Turnstile.
- La Content Security Policy consente script e stili solo da file propri e da fonti autorizzate: niente script o stili inline.
- **Da decidere:** il README indica Hostinger come hosting, ma il repository contiene anche una configurazione Vercel attiva. Gli endpoint PHP dipendono da questa scelta.

## Brand Commitments

- Nome: SitePloy.
- Voce attuale: prima persona singolare, diretta, senza gergo inutile. I valori dichiarati sono chiarezza, concretezza e curiosità.
- Alessio è presentato apertamente come fondatore e sviluppatore, diplomato in informatica e prossimo studente di Ingegneria Informatica a Torino.
- Marchio e icone: `public/assets/img/` (favicon, icone, immagine social).

## Evidence on Hand

SitePloy è agli inizi: **al momento non esistono progetti per clienti, testimonianze o certificati confermati da mostrare.** Il lavoro futuro non deve inventare né far intendere clienti, loghi, numeri, risultati, recensioni o case study.

La pagina Chi sono contiene voci di certificato segnaposto e afferma che Alessio ha ottenuto certificati Google. Queste voci non vanno presentate come reali finché non vengono confermate. Manca anche la foto di Alessio, prevista in `assets/img/alessio.jpg`.

Gli esempi di flusso e codice nelle pagine Home e Servizi sono illustrazioni del servizio, non lavori consegnati.

## Product Principles

1. **PMI prima.** Parlare dei problemi quotidiani di chi gestisce un'impresa, prima che della tecnologia. Le agenzie non devono mai sentirsi escluse, ma non guidano le scelte.
2. **Mostrare il collegamento.** Sito e automazione vanno presentati come un unico lavoro: è la promessa che un fornitore di soli siti non può fare.
3. **La persona è la garanzia.** Finché non ci sono prove di clienti, la fiducia nasce dal parlare direttamente con Alessio e dalla chiarezza del metodo.
4. **Solo affermazioni vere.** Meglio una pagina con meno contenuti che una prova inventata o lasciata intendere.
5. **Il sito è la dimostrazione.** Velocità, cura e semplicità del sito sono il primo esempio concreto di ciò che SitePloy vende.
