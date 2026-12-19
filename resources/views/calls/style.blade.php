<style nonce="{{ $cspNonce ?? '' }}">
.call{padding-block:clamp(28px,5vw,74px);overflow-wrap:anywhere}
.call .eyeline{font:700 .82rem var(--head);letter-spacing:.09em;text-transform:uppercase;color:var(--green);margin:0 0 16px}
.call h1{font-size:clamp(2rem,4.4vw,3.8rem);max-width:23ch;letter-spacing:-.036em;line-height:1.09}
.call h2{font-size:clamp(1.35rem,2.25vw,2rem);line-height:1.22;margin:1.3em 0 .5em}
.call p{max-width:68ch;margin:12px 0 18px}
.call .spread{display:grid;grid-template-columns:minmax(0,1fr) minmax(255px,31%);gap:clamp(24px,5vw,76px);align-items:start}
.call .brief{background:var(--cream);border-top:5px solid var(--orange);padding:clamp(18px,3vw,34px);color:var(--forest)}
.call .brief h2,.call .listing h2{margin:0 0 12px}
.call .brief a:not(.btn){display:block;padding:12px 0;border-top:1px solid var(--line)}
.call .listing{display:grid;grid-template-columns:1fr 3fr auto;gap:26px;align-items:center;border-top:1px solid var(--line);padding:32px 0}
.call .listing h2 a{text-decoration:none;color:var(--forest)}
.call .listing h2 a:hover{text-decoration:underline}
.call .listing p{margin:0}
.call .actions{display:flex;align-items:center;gap:18px;flex-wrap:wrap;margin:24px 0}
.call .question{display:block;margin:24px 0;font-weight:600;color:var(--forest)}
.call .question .inp{width:100%;margin:8px 0;min-height:48px;font:400 17px/1.5 var(--body)}
.call .question textarea.inp{height:auto;min-height:155px;resize:vertical}
.call .checkline{display:flex;align-items:flex-start;gap:12px;font-weight:400}
.call .checkline input{flex:none;width:21px;height:21px;margin-top:4px;accent-color:var(--forest)}
.call .answer{white-space:pre-wrap;overflow-wrap:anywhere}
.call .sectionlink{display:flex;justify-content:space-between;gap:1em;align-items:baseline}
.call progress{width:100%;accent-color:var(--green)}
.call details{border-top:1px solid var(--line);padding:16px 0}
.call summary{cursor:pointer;font-weight:700}
.call .btn{white-space:normal;text-align:center}
@media(max-width:760px){.call .listing,.call .spread{grid-template-columns:1fr;gap:15px}.call .listing{justify-items:start}.call .brief{margin-top:14px}.call .btn{width:100%}}
</style>