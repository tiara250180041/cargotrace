<div class="au-scene" aria-hidden="true">
    <div class="au-aurora"><i></i><i></i><i></i></div>
    <div class="au-grid"></div>
    <canvas id="au-particles"></canvas>
    <div class="au-beam" style="top:22%"></div><div class="au-beam" style="top:47%;animation-delay:-2.5s;width:22vw"></div><div class="au-beam" style="top:63%;animation-delay:-4.2s"></div>
    <div class="au-orbit o2"><span>🚢</span></div>
    <div class="au-orbit"><span>✈️</span></div>
    <div class="au-globe"><div class="land">@for ($k = 0; $k < 2; $k++)<svg viewBox="0 0 400 400" preserveAspectRatio="none"><g fill="#34d399" opacity=".85"><path d="M30 120c25-30 70-35 95-15s40 5 55 30-5 45-35 55-30 35-55 30-60-20-70-45-5-35 10-55z"/><path d="M140 250c25-10 45 5 50 30s-10 60-30 75-35-10-35-40 0-55 15-65z"/><path d="M230 80c35-25 85-20 110 10s20 50-10 65-35 30-60 20-45-35-50-55 0-30 10-40z"/><path d="M250 210c30-10 60 0 75 25s-5 45-30 50-50-5-55-30 0-35 10-45z"/><path d="M345 300c15-5 30 5 30 20s-15 25-30 20-15-30 0-40z"/></g><g fill="#a7f3d0" opacity=".5"><circle cx="80" cy="330" r="14"/><circle cx="200" cy="30" r="10"/><circle cx="360" cy="150" r="9"/></g></svg>@endfor</div></div>
    <div class="au-stars">@foreach ([[8,10],[22,6],[35,18],[48,8],[61,15],[74,5],[86,12],[93,22],[14,26],[55,28]] as $i => [$l,$t])<i style="left:{{ $l }}%;top:{{ $t }}%;animation-delay:-{{ $i * 0.4 }}s"></i>@endforeach</div>
    <div class="au-cloud" style="top:10%;animation-duration:60s"></div>
    <div class="au-cloud" style="top:28%;animation-duration:85s;animation-delay:-30s;transform:scale(.7)"></div>
    <div class="au-plane">✈️</div>
    <div class="au-sea">
        <svg class="au-wave" viewBox="0 0 1200 40" preserveAspectRatio="none"><path d="M0 20 Q50 0 100 20 T200 20 T300 20 T400 20 T500 20 T600 20 T700 20 T800 20 T900 20 T1000 20 T1100 20 T1200 20 V40 H0Z" fill="#7dd3fc"/></svg>
        <svg class="au-wave w2" viewBox="0 0 1200 40" preserveAspectRatio="none"><path d="M0 20 Q50 5 100 20 T200 20 T300 20 T400 20 T500 20 T600 20 T700 20 T800 20 T900 20 T1000 20 T1100 20 T1200 20 V40 H0Z" fill="#bae6fd"/></svg>
    </div>
    <div class="au-ship">🚢</div>
    <div class="au-road"></div>
    <div class="au-truck"><span>🚚</span></div>
    <div class="au-bike"><span>🏍️</span></div>
</div>
