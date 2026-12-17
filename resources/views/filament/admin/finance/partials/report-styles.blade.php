<style>
    .livcci-fin { display: grid; gap: 1rem; font-size: .875rem; }
    .livcci-fin__controls { display: flex; flex-wrap: wrap; gap: 1rem; align-items: end; }
    .livcci-fin__controls label { display: grid; gap: .25rem; font-size: .8rem; color: rgb(107 114 128); }
    .livcci-fin__controls select, .livcci-fin__controls input { border: 1px solid rgb(209 213 219); border-radius: .5rem; padding: .4rem .6rem; font-size: .9rem; color: inherit; background: transparent; }
    .livcci-fin__meta { color: rgb(107 114 128); margin-left: auto; }
    .livcci-fin__table { width: 100%; border-collapse: collapse; background: white; border-radius: .75rem; overflow: hidden; box-shadow: 0 0 0 1px rgb(0 0 0 / .06); }
    .dark .livcci-fin__table, .dark .livcci-fin__card { background: rgb(17 24 39); box-shadow: 0 0 0 1px rgb(255 255 255 / .08); }
    .livcci-fin__table th, .livcci-fin__table td { padding: .5rem .9rem; border-bottom: 1px solid rgb(0 0 0 / .05); text-align: left; }
    .livcci-fin__table th { font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; color: rgb(107 114 128); }
    .livcci-fin__table .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .livcci-fin__table .group td { font-weight: 600; background: rgb(0 0 0 / .02); font-size: .8rem; }
    .livcci-fin__table .total td { font-weight: 700; border-top: 2px solid rgb(0 0 0 / .12); }
    .livcci-fin .good { color: rgb(22 163 74); }
    .livcci-fin .bad { color: rgb(220 38 38); }
    .livcci-fin .muted { color: rgb(107 114 128); }
    .livcci-fin__bar { height: .4rem; border-radius: 9999px; background: rgb(0 0 0 / .07); overflow: hidden; min-width: 5rem; }
    .livcci-fin__bar span { display: block; height: 100%; background: var(--primary-500); }
    .livcci-fin__bar span.over { background: rgb(220 38 38); }
    .livcci-fin__cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)); gap: 1rem; }
    .livcci-fin__card { background: white; border-radius: .75rem; padding: 1rem; box-shadow: 0 0 0 1px rgb(0 0 0 / .06); display: grid; gap: .35rem; }
    .livcci-fin__card h3 { font-weight: 700; font-size: 1rem; }
    .livcci-fin__card .row { display: flex; justify-content: space-between; gap: .5rem; }
    .livcci-fin__card .row span:last-child { font-variant-numeric: tabular-nums; }
    .livcci-fin a.link { color: var(--primary-600); }
</style>
