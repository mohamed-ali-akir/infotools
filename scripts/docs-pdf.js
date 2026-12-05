// Usage : installer marked, mermaid et playwright là où Node les trouve (npm i marked mermaid playwright,
//   dans scripts/ ou dans un dossier parent), puis :
//   DOCS_DIR=/chemin/vers/infotools/docs node docs-pdf.js   (par défaut : le dossier docs/ à côté de scripts/)
// Convertit les documents Markdown du projet en PDF (schémas Mermaid dessinés)
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const { marked } = require('marked');
const DOCS = process.env.DOCS_DIR || path.resolve(__dirname, '..', 'docs');
const OUT = DOCS + '/pdf';
const MERMAID = require.resolve('mermaid/dist/mermaid.min.js');
const files = {
  'DOC-TECHNIQUE.md': 'Documentation technique',
  'DOC-UTILISATEUR.md': 'Documentation utilisateur',
  'rapport-execution.md': 'Rapport d\'exécution des tests',
  'plan-tests-securite.md': 'Plan de tests de sécurité',
  'GUIDE-LARAVEL.md': 'Guide Laravel',
  'PREPARATION-ORAL.md': 'Préparation à l\'oral',
  'EXERCICES.md': 'Exercices de maîtrise du code',
  'SCHEMA-COMMUN.md': 'Proposition de schéma commun',
  'dossier-projet/GANTT.md': 'Gantt mission 2',
  'dossier-projet/DEVIS-MISSION2.md': 'Devis mission 2',
  'dossier-projet/MODELE-COMPTE-RENDU.md': 'Modèle de compte rendu',
};
const css = `
  body{font-family:'DejaVu Sans',Arial,sans-serif;font-size:10.5pt;line-height:1.45;color:#1d1d1f;margin:0}
  h1{font-size:20pt;color:#1f3a5f;border-bottom:3px solid #1f3a5f;padding-bottom:6px}
  h2{font-size:14pt;color:#1f3a5f;margin-top:22px;border-bottom:1px solid #d0d7de;padding-bottom:3px;page-break-after:avoid}
  h3{font-size:11.5pt;margin-top:16px;page-break-after:avoid}
  table{border-collapse:collapse;width:100%;margin:8px 0;font-size:9pt;page-break-inside:auto}
  tr{page-break-inside:avoid} th,td{border:1px solid #d0d7de;padding:4px 6px;text-align:left;vertical-align:top}
  th{background:#eef2f7} code{font-family:'DejaVu Sans Mono',monospace;font-size:8.5pt;background:#f3f4f6;padding:1px 3px;border-radius:3px}
  pre{background:#f6f8fa;border:1px solid #e1e4e8;padding:8px;border-radius:4px;white-space:pre-wrap;word-break:break-all;page-break-inside:avoid}
  pre code{background:none;padding:0} img{max-width:100%;border:1px solid #d0d7de;border-radius:4px;page-break-inside:avoid}
  blockquote{border-left:4px solid #1f3a5f;margin:8px 0;padding:4px 12px;background:#f5f8fc}
  .mermaid{text-align:center;page-break-inside:avoid;margin:10px 0} hr{border:0;border-top:1px solid #e1e4e8}`;

(async () => {
  fs.mkdirSync(OUT, { recursive: true });
  const b = await chromium.launch();
  const echecs = [];
  for (const [file, title] of Object.entries(files)) {
    let md = fs.readFileSync(path.join(DOCS, file), 'utf8');
    // blocs mermaid -> <div class="mermaid"> ; liens .md internes -> texte
    md = md.replace(/```mermaid\n([\s\S]*?)```/g, (_, c) => `<div class="mermaid">\n${c}</div>`);
    md = md.replace(/<details>/g, '<details open>'); // corrections dépliées dans le PDF
    const body = marked.parse(md);
    const html = `<!doctype html><html lang="fr"><head><meta charset="utf-8"><base href="file://${DOCS}/">
      <title>${title}</title><style>${css}</style></head><body>${body}
      <script src="file://${MERMAID}"></script>
      <script>mermaid.initialize({startOnLoad:false,theme:'neutral'});mermaid.run().then(()=>document.body.dataset.ready=1).catch(e=>{document.body.dataset.ready=1;document.body.dataset.err=e.message});</script>
      </body></html>`;
    const tmp = path.join(__dirname, path.basename(file) + '.html');
    fs.writeFileSync(tmp, html);
    const p = await b.newPage();
    try {
      await p.goto('file://' + tmp);
      await p.waitForFunction(() => document.body.dataset.ready, null, { timeout: 30000 });
      const err = await p.evaluate(() => document.body.dataset.err || '');
      const out = path.join(OUT, path.basename(file).replace('.md', '.pdf'));
      await p.pdf({ path: out, format: 'A4', margin: { top: '16mm', bottom: '16mm', left: '14mm', right: '14mm' },
        displayHeaderFooter: true, headerTemplate: '<span></span>',
        footerTemplate: `<div style="font-size:8px;width:100%;text-align:center;color:#888">CRM InfoTools – ${title} – page <span class="pageNumber"></span>/<span class="totalPages"></span></div>`,
        printBackground: true });
      console.log(file, '->', path.basename(out), err ? 'ERREUR MERMAID: ' + err : 'ok', (fs.statSync(out).size / 1024 | 0) + ' Ko');
      if (err) echecs.push(file); // un schéma cassé ne doit pas finir dans une release
    } finally {
      await p.close();
      fs.rmSync(tmp, { force: true }); // la page HTML intermédiaire ne reste pas dans scripts/, même en cas d'erreur
    }
  }
  await b.close();
  if (echecs.length) {
    console.error('Erreur Mermaid dans : ' + echecs.join(', '));
    process.exit(1);
  }
})().catch((e) => { console.error(e); process.exit(1); });
