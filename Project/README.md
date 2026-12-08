
**Belangrijk: zorg er altijd voor dat je de laatste code op github van de main branch hebt!**

# Stap 1

**U-01 Als student wil ik op het dashboard kunnen zien hoeveel kledingstukken er in de winkel aanwezig, uitgegeven en vermist zijn, zodat ik direct inzicht heb in de actuele voorraad.

```bash
git checkout -b u_01_clothing
```


# Stap 2 

Als ik eenmaal iets heb wat ik will pushen dan doe ik het volgende:

```bash
git add .
```

Om alle bestanden toe te voegen aan wat ik wil

```bash
git commit -m 'feat: begin dashboard pagina'
```

Een commit bericht met aan het begin de tekst: 'feat', wat staat voor feature


```bash
git push --set-upstream origin u_01_dashboard
```

Om de code te pushen naar de branch, normaal is het alleen een `git push` maar omdat het de eerste push van deze branch is moeten we de rest ook doen.


# Stap 3

Als je nu naar de github repo gaat zie je de tekst: 'Compare & pull request', klik daarop om een pull request te openen en laat vervolgens een andere teamlid je code lezen en mergen.
