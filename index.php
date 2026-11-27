<?php
// tell search engines the site is temporarily down for maintenance:
// 503 + Retry-After = "come back later, keep the old index" (Google's
// recommended signal for maintenance mode), X-Robots-Tag/noindex = don't
// index this placeholder page itself.
http_response_code(503);
header('Retry-After: 86400');   // suggest re-crawling in a day
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');  // the page carries the visitor's address

// client address, same way as svision/php/main.php: behind a reverse proxy
// (nginx) REMOTE_ADDR is the proxy itself, the real client is in
// X-Forwarded-For. The header comes from the client, so it is escaped.
$clientIP = $_SERVER['REMOTE_ADDR'] ?? '';
if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
  $clientIP = $_SERVER['HTTP_X_FORWARDED_FOR'];
}
$clientIP = substr(trim($clientIP), 0, 100);

// protocol of the connection: decided from the last address in the list —
// that one was appended by the proxy next to this server, the ones before
// it are whatever the client sent
$parts = explode(',', $clientIP);
$lastIP = trim(end($parts));
$connection = '';
if (filter_var($lastIP, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
    || preg_match('/^::ffff:\d+\.\d+\.\d+\.\d+$/i', $lastIP)) {   // IPv4-mapped
  $connection = 'IPv4 connection';
}
elseif (filter_var($lastIP, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
  $connection = 'IPv6 connection';
}
$clientIP = htmlspecialchars($clientIP, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Working&hellip;</title>
<style>
  :root {
    --hall-top: #16233d;
    --hall-bottom: #2c4468;
    --accent: #ffc93c;
    --steel: #5d7ca6;
    --steel-dark: #3a5378;
  }
  * { margin: 0; padding: 0; box-sizing: border-box; }
  html { height: 100%; }
  body {
    min-height: 100%;
    background: linear-gradient(180deg, var(--hall-top) 0%, var(--hall-bottom) 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    padding: 1rem;
  }
  /* scene limited by window width, 1000px, and available height (aspect 1200:620) */
  svg {
    display: block;
    width: min(94vw, 1000px, max(280px, calc((100vh - 2rem) * 1200 / 620)));
    height: auto;
    aspect-ratio: 1200 / 620;
  }

  /* connection protocol in the bottom right corner; hovering (or focusing —
     tap on a touch screen) shows the client address above it */
  .client-ip {
    position: fixed;
    right: 0.6rem;
    bottom: 0.4rem;
    font: 0.75rem/1.2 ui-monospace, Menlo, Consolas, monospace;
    color: var(--steel);
    cursor: default;
    outline: none;
  }
  .client-ip__address {
    position: absolute;
    right: 0;
    bottom: 100%;
    margin-bottom: 0.3rem;
    padding: 0.3rem 0.5rem;
    width: max-content;
    max-width: calc(100vw - 1.2rem);
    overflow-wrap: anywhere;
    text-align: right;
    border: 1px solid var(--steel-dark);
    border-radius: 4px;
    background: var(--hall-top);
    color: #c9d6e8;
    visibility: hidden;
    opacity: 0;
    transition: opacity 0.15s;
  }
  .client-ip:hover .client-ip__address,
  .client-ip:focus .client-ip__address {
    visibility: visible;
    opacity: 1;
  }

  /* ---------- SVG animations ---------- */
  /* transform-box only on the animated elements themselves — a global
     `svg *` rule would also re-anchor the rotate() attributes that place
     the gear teeth, making every gear jump once CSS kicks in */
  .gear, .box, .beacon-glow,
  .steam1 circle, .steam1b circle, .steam2 circle, .steam2b circle {
    transform-box: fill-box;
  }
  .beacon-glow,
  .steam1 circle, .steam1b circle, .steam2 circle, .steam2b circle {
    transform-origin: 50% 50%;
  }

  /* ===== gears — flywheels keep spinning all the time ===== */
  .gear { transform-origin: 50% 50%; animation: spin linear infinite; }
  @keyframes spin       { to { transform: rotate(360deg); } }
  @keyframes spin-back  { to { transform: rotate(-360deg); } }
  .gear--big    { animation-duration: 12s; }
  .gear--small  { animation-duration: 7.2s; animation-name: spin-back; }
  .gear--big2   { animation-duration: 16s; animation-name: spin-back; }
  .gear--small2 { animation-duration: 9s; }
  .gear--bg1    { animation-duration: 40s; }
  .gear--bg2    { animation-duration: 26s; animation-name: spin-back; }
  .gear--bg3    { animation-duration: 34s; }

  /* ===== one production cycle = 14 s =====
     box: arrives on the belt → press 1 (squash to 55 %) →
     press 2 (squash to 28 %) → leaves to the right */
  .box {
    transform-origin: 50% 100%;                 /* squash towards the belt */
    animation: box-move 14s ease-in-out infinite;
  }
  @keyframes box-move {
    0%          { transform: translateX(-560px) scaleY(1); }    /* off-screen left */
    20%, 22.5%  { transform: translateX(0)      scaleY(1); }    /* under press 1 */
    24%, 27%    { transform: translateX(0)      scaleY(0.55); } /* squashed once */
    45%, 47.5%  { transform: translateX(350px)  scaleY(0.55); } /* under press 2 */
    49%, 52%    { transform: translateX(350px)  scaleY(0.28); } /* squashed flat */
    72%, 100%   { transform: translateX(810px)  scaleY(0.28); } /* off-screen right */
  }
  /* a second box follows half a cycle later */
  .box--2 { animation-delay: -7s; }

  /* press rams — one strike per box per press
     (box A hits press 1 at ~23 % and press 2 at ~48 %;
      box B runs half a cycle ahead: press 1 at ~73 %, press 2 at ~98 %) */
  /* each strike has two stages: a fast approach down to the box lid
     (ty 70 = lid of a full box, ty 92.5 = lid of a half-squashed one),
     then a slow pressing stage that runs at exactly the same pace as the
     box's scaleY squash (22.5→24 %, 47.5→49 %, 72.5→74 %, 97.5→99 %) */
  .ram1 { animation: ram1-cycle 14s ease-in-out infinite; }
  @keyframes ram1-cycle {
    0%, 21%   { transform: translateY(0); }
    22.5%     { transform: translateY(70px); }    /* touch box A's lid */
    24%       { transform: translateY(92px); }    /* pressed */
    26%       { transform: translateY(92px); }
    29%       { transform: translateY(0); }
    71%       { transform: translateY(0); }
    72.5%     { transform: translateY(70px); }    /* touch box B's lid */
    74%       { transform: translateY(92px); }
    76%       { transform: translateY(92px); }
    79%, 100% { transform: translateY(0); }
  }
  /* press 2's second strike spans the loop seam (97.5 % → 2 %),
     so the cycle starts mid-strike */
  .ram2 { animation: ram2-cycle 14s ease-in-out infinite; }
  @keyframes ram2-cycle {
    0%, 2%    { transform: translateY(106px); }   /* holding box B's strike */
    5%        { transform: translateY(0); }
    46%       { transform: translateY(0); }
    47.5%     { transform: translateY(92.5px); }  /* touch box A's lid */
    49%       { transform: translateY(106px); }   /* pressed */
    51%       { transform: translateY(106px); }
    54%, 96%  { transform: translateY(0); }
    97.5%     { transform: translateY(92.5px); }  /* touch box B's lid */
    99%, 100% { transform: translateY(106px); }
  }

  /* steam puffs on each press strike */
  .steam1 circle { animation: puff 14s ease-out infinite; opacity: 0; }
  @keyframes puff {
    0%, 23%   { opacity: 0; transform: translate(0, 0) scale(0.4); }
    26%       { opacity: 0.85; }
    33%       { opacity: 0; transform: translate(0, -34px) scale(1.5); }
    100%      { opacity: 0; }
  }
  .steam1b circle { animation: puff-b 14s ease-out infinite; opacity: 0; }
  @keyframes puff-b {
    0%, 73%   { opacity: 0; transform: translate(0, 0) scale(0.4); }
    76%       { opacity: 0.85; }
    83%       { opacity: 0; transform: translate(0, -34px) scale(1.5); }
    100%      { opacity: 0; }
  }
  .steam2 circle { animation: puff2 14s ease-out infinite; opacity: 0; }
  @keyframes puff2 {
    0%, 48%   { opacity: 0; transform: translate(0, 0) scale(0.4); }
    51%       { opacity: 0.85; }
    58%       { opacity: 0; transform: translate(0, -34px) scale(1.5); }
    100%      { opacity: 0; }
  }
  /* box B's press-2 strike spans the loop seam, so this puff starts rising
     at 100 % and finishes dissipating just after 0 % */
  .steam2b circle { animation: puff2-b 14s ease-out infinite; opacity: 0; }
  @keyframes puff2-b {
    0%        { opacity: 0.6;  transform: translate(0, -14px) scale(1); }
    7%        { opacity: 0;    transform: translate(0, -34px) scale(1.5); }
    8%, 97%   { opacity: 0;    transform: translate(0, 0) scale(0.4); }
    100%      { opacity: 0.85; transform: translate(0, -6px) scale(0.8); }
  }

  /* conveyor belt surface — runs whenever a box is travelling, stops during
     the four press strikes (both paused boxes are then under a press, the
     other one waits off-screen); all offsets are multiples of the dash
     period (10+8=18) so the loop seam is invisible */
  .belt-strip {
    stroke-dasharray: 10 8;
    animation: belt-run 14s ease-in-out infinite;
  }
  @keyframes belt-run {
    0%        { stroke-dashoffset: 0; }
    22%, 27%  { stroke-dashoffset: -288; }    /* press 1 strikes box A */
    45%, 50%  { stroke-dashoffset: -540; }    /* press 2 strikes box A */
    72%, 77%  { stroke-dashoffset: -810; }    /* press 1 strikes box B */
    95%, 100% { stroke-dashoffset: -1080; }   /* press 2 strikes box B (=0 mod 18) */
  }

  /* warning beacons on the presses */
  .beacon { animation: blink 1.6s ease-in-out infinite; }
  .beacon--2 { animation-delay: 0.8s; }
  @keyframes blink {
    0%, 100% { opacity: 0.15; }
    50% { opacity: 1; }
  }
  .beacon-glow { animation: glow 1.6s ease-in-out infinite; }
  .beacon-glow--2 { animation-delay: 0.8s; }
  @keyframes glow {
    0%, 100% { opacity: 0; transform: scale(0.6); }
    50% { opacity: 0.5; transform: scale(1); }
  }

  /* control-panel LEDs flicker */
  .led { animation: led-blink 2.4s steps(1) infinite; }
  .led:nth-child(2n) { animation-delay: 0.7s; }
  .led:nth-child(3n) { animation-delay: 1.3s; }
  .led:nth-child(4n) { animation-delay: 1.9s; }
  @keyframes led-blink {
    0%, 100% { opacity: 1; }
    40%, 70% { opacity: 0.2; }
  }

  /* hall windows light up one after another */
  .win { animation: light-up 9s ease-in-out infinite; }
  .win:nth-child(2n) { animation-delay: 3s; }
  .win:nth-child(3n) { animation-delay: 6s; }
  @keyframes light-up {
    0%, 100% { fill: #22355c; }
    50% { fill: #46648c; }
  }

  @media (prefers-reduced-motion: reduce) {
    svg * { animation: none !important; }
  }
</style>
</head>
<body>

<svg viewBox="0 0 1200 620" xmlns="http://www.w3.org/2000/svg" role="img"
     aria-label="Animated illustration of a factory line: boxes travel on a conveyor belt and are flattened by two presses while gears spin">
  <defs>
    <linearGradient id="beam" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#54759e"/>
      <stop offset="1" stop-color="#3d5a82"/>
    </linearGradient>
    <linearGradient id="ramhead" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#e0a92e"/>
      <stop offset="1" stop-color="#c98f3d"/>
    </linearGradient>
    <!-- 8-tooth gear centred at 0,0 (outer radius ~48); fill inherited from <use> -->
    <g id="gear">
      <rect x="-7" y="-48" width="14" height="18" rx="3"/>
      <rect x="-7" y="-48" width="14" height="18" rx="3" transform="rotate(45)"/>
      <rect x="-7" y="-48" width="14" height="18" rx="3" transform="rotate(90)"/>
      <rect x="-7" y="-48" width="14" height="18" rx="3" transform="rotate(135)"/>
      <rect x="-7" y="-48" width="14" height="18" rx="3" transform="rotate(180)"/>
      <rect x="-7" y="-48" width="14" height="18" rx="3" transform="rotate(225)"/>
      <rect x="-7" y="-48" width="14" height="18" rx="3" transform="rotate(270)"/>
      <rect x="-7" y="-48" width="14" height="18" rx="3" transform="rotate(315)"/>
      <circle r="36"/>
      <circle r="24" fill="#000" opacity="0.25"/>
      <rect x="-28" y="-4" width="56" height="8" rx="4"/>
      <rect x="-4" y="-28" width="8" height="56" rx="4"/>
      <circle r="8"/>
    </g>
  </defs>

  <!-- back wall windows -->
  <g>
    <rect class="win" x="70"  y="60" width="90" height="120" rx="4" fill="#22355c"/>
    <rect class="win" x="180" y="60" width="90" height="120" rx="4" fill="#22355c"/>
    <rect class="win" x="930" y="60" width="90" height="120" rx="4" fill="#22355c"/>
    <rect class="win" x="1040" y="60" width="90" height="120" rx="4" fill="#22355c"/>
    <g stroke="#2e4568" stroke-width="5">
      <line x1="115" y1="60" x2="115" y2="180"/><line x1="70" y1="120" x2="160" y2="120"/>
      <line x1="225" y1="60" x2="225" y2="180"/><line x1="180" y1="120" x2="270" y2="120"/>
      <line x1="975" y1="60" x2="975" y2="180"/><line x1="930" y1="120" x2="1020" y2="120"/>
      <line x1="1085" y1="60" x2="1085" y2="180"/><line x1="1040" y1="120" x2="1130" y2="120"/>
    </g>
  </g>

  <!-- pipes along the ceiling -->
  <g stroke="#3a5378" fill="none">
    <line x1="0" y1="26" x2="1200" y2="26" stroke-width="14"/>
    <line x1="0" y1="44" x2="1200" y2="44" stroke-width="8"/>
    <line x1="330" y1="33" x2="330" y2="150" stroke-width="10"/>
    <line x1="920" y1="33" x2="920" y2="120" stroke-width="10"/>
  </g>
  <g fill="#46648c">
    <rect x="320" y="140" width="20" height="14" rx="3"/>
    <rect x="910" y="110" width="20" height="14" rx="3"/>
    <circle cx="330" cy="26" r="10"/>
    <circle cx="920" cy="26" r="10"/>
  </g>

  <!-- big decorative gear train in the background
       (translate/scale live on wrapper <g>s — the CSS rotation on <use>
        would otherwise override a transform attribute set there) -->
  <g opacity="0.35">
    <g transform="translate(150 300) scale(1.7)"><use href="#gear" class="gear gear--bg1" fill="#3a5378"/></g>
    <g transform="translate(276 236) scale(1.1)"><use href="#gear" class="gear gear--bg2" fill="#33496e"/></g>
    <g transform="translate(1070 290) scale(1.4)"><use href="#gear" class="gear gear--bg3" fill="#3a5378"/></g>
  </g>

  <!-- floor -->
  <rect x="0" y="560" width="1200" height="60" fill="#243755"/>
  <rect x="0" y="556" width="1200" height="6" fill="#2e4568"/>

  <!-- stack of finished flattened boxes by the right wall -->
  <g>
    <rect x="1090" y="546" width="86" height="14" rx="3" fill="#c98f3d"/>
    <rect x="1096" y="532" width="86" height="14" rx="3" fill="#b57f34"/>
    <rect x="1092" y="518" width="86" height="14" rx="3" fill="#c98f3d"/>
    <rect x="1098" y="504" width="86" height="14" rx="3" fill="#b57f34"/>
  </g>

  <!-- control panel -->
  <g>
    <rect x="985" y="470" width="70" height="90" rx="6" fill="#3a5378"/>
    <rect x="993" y="480" width="54" height="30" rx="3" fill="#22355c"/>
    <g>
      <circle class="led" cx="1000" cy="524" r="4" fill="#8fdca4"/>
      <circle class="led" cx="1014" cy="524" r="4" fill="#ffd97a"/>
      <circle class="led" cx="1028" cy="524" r="4" fill="#ff9b78"/>
      <circle class="led" cx="1042" cy="524" r="4" fill="#8fdca4"/>
      <circle class="led" cx="1000" cy="540" r="4" fill="#ffd97a"/>
      <circle class="led" cx="1014" cy="540" r="4" fill="#8fdca4"/>
      <circle class="led" cx="1028" cy="540" r="4" fill="#9ed3ff"/>
      <circle class="led" cx="1042" cy="540" r="4" fill="#ff9b78"/>
    </g>
  </g>

  <!-- ============ PRESS 1 (cx = 450) ============ -->
  <g>
    <!-- columns -->
    <rect x="396" y="180" width="16" height="380" fill="url(#beam)"/>
    <rect x="488" y="180" width="16" height="380" fill="url(#beam)"/>
    <!-- ram: rod + head (drawn first — the rod hides behind the beam and sleeve) -->
    <g class="ram1">
      <rect x="442" y="150" width="16" height="186" fill="#9fb3cc"/>
      <rect x="404" y="330" width="92" height="30" rx="5" fill="url(#ramhead)"/>
      <rect x="404" y="352" width="92" height="8" rx="4" fill="#a8442f"/>
    </g>
    <!-- top beam -->
    <rect x="384" y="146" width="132" height="44" rx="6" fill="url(#beam)"/>
    <rect x="384" y="146" width="132" height="10" rx="5" fill="#6e8cb4"/>
    <!-- hydraulic sleeve (static, the rod slides out of it) -->
    <rect x="434" y="188" width="32" height="92" rx="4" fill="#46648c"/>
    <!-- drive gears: big amber one on the beam, small red one low on the left column -->
    <g transform="translate(414 108) scale(0.82)"><use href="#gear" class="gear gear--big" fill="#e0a92e"/></g>
    <g transform="translate(404 285) scale(0.45)"><use href="#gear" class="gear gear--small" fill="#d64545"/></g>
    <!-- warning beacon -->
    <g>
      <circle class="beacon-glow" cx="530" cy="140" r="14" fill="#ff5a4e"/>
      <circle class="beacon" cx="530" cy="140" r="6" fill="#ff5a4e"/>
      <rect x="526" y="145" width="8" height="8" fill="#e0a92e"/>
    </g>
    <!-- steam on strike -->
    <g class="steam1" fill="#c9d6e8">
      <circle cx="392" cy="470" r="8"/>
      <circle cx="380" cy="462" r="6"/>
    </g>
    <g class="steam1b" fill="#c9d6e8">
      <circle cx="508" cy="470" r="8"/>
      <circle cx="520" cy="462" r="6"/>
    </g>
  </g>

  <!-- ============ PRESS 2 (cx = 800) ============ -->
  <g>
    <rect x="746" y="180" width="16" height="380" fill="url(#beam)"/>
    <rect x="838" y="180" width="16" height="380" fill="url(#beam)"/>
    <g class="ram2">
      <rect x="792" y="150" width="16" height="186" fill="#9fb3cc"/>
      <rect x="754" y="330" width="92" height="30" rx="5" fill="url(#ramhead)"/>
      <rect x="754" y="352" width="92" height="8" rx="4" fill="#a8442f"/>
    </g>
    <rect x="734" y="146" width="132" height="44" rx="6" fill="url(#beam)"/>
    <rect x="734" y="146" width="132" height="10" rx="5" fill="#6e8cb4"/>
    <rect x="784" y="188" width="32" height="92" rx="4" fill="#46648c"/>
    <!-- drive gears laid out differently from press 1: big steel-blue one
         on the right column, small brick-red one centred above the beam -->
    <g transform="translate(858 252) scale(0.72)"><use href="#gear" class="gear gear--big2" fill="#9fb3cc"/></g>
    <g transform="translate(800 112) scale(0.48)"><use href="#gear" class="gear gear--small2" fill="#c9573f"/></g>
    <g>
      <circle class="beacon-glow beacon-glow--2" cx="880" cy="140" r="14" fill="#ff5a4e"/>
      <circle class="beacon beacon--2" cx="880" cy="140" r="6" fill="#ff5a4e"/>
      <rect x="876" y="145" width="8" height="8" fill="#e0a92e"/>
    </g>
    <g class="steam2" fill="#c9d6e8">
      <circle cx="742" cy="470" r="8"/>
      <circle cx="730" cy="462" r="6"/>
    </g>
    <g class="steam2b" fill="#c9d6e8">
      <circle cx="858" cy="470" r="8"/>
      <circle cx="870" cy="462" r="6"/>
    </g>
  </g>

  <!-- ============ CONVEYOR ============ -->
  <g>
    <!-- boxes ride behind the belt frame, clipped at both ends of the scene -->
    <g class="box">
      <rect x="415" y="430" width="70" height="50" rx="4" fill="#c98f3d"/>
      <rect x="415" y="430" width="70" height="12" rx="4" fill="#e0a92e"/>
      <rect x="446" y="430" width="8"  height="50" fill="#a8743a"/>
    </g>
    <g class="box box--2">
      <rect x="415" y="430" width="70" height="50" rx="4" fill="#b57f34"/>
      <rect x="415" y="430" width="70" height="12" rx="4" fill="#d69a2b"/>
      <rect x="446" y="430" width="8"  height="50" fill="#96662f"/>
    </g>

    <!-- belt body -->
    <rect x="40" y="480" width="1120" height="20" rx="10" fill="#2b3a55" stroke="#4a628a" stroke-width="2"/>
    <line class="belt-strip" x1="46" y1="480" x2="1154" y2="480" stroke="#7d95ba" stroke-width="3"/>
    <!-- rollers -->
    <g fill="#4a628a">
      <circle cx="60" cy="490" r="5"/><circle cx="120" cy="490" r="5"/>
      <circle cx="180" cy="490" r="5"/><circle cx="240" cy="490" r="5"/>
      <circle cx="300" cy="490" r="5"/><circle cx="360" cy="490" r="5"/>
      <circle cx="420" cy="490" r="5"/><circle cx="480" cy="490" r="5"/>
      <circle cx="540" cy="490" r="5"/><circle cx="600" cy="490" r="5"/>
      <circle cx="660" cy="490" r="5"/><circle cx="720" cy="490" r="5"/>
      <circle cx="780" cy="490" r="5"/><circle cx="840" cy="490" r="5"/>
      <circle cx="900" cy="490" r="5"/><circle cx="960" cy="490" r="5"/>
      <circle cx="1020" cy="490" r="5"/><circle cx="1080" cy="490" r="5"/>
      <circle cx="1140" cy="490" r="5"/>
    </g>
    <!-- legs -->
    <g fill="#3a5378">
      <rect x="80"  y="500" width="12" height="60"/>
      <rect x="330" y="500" width="12" height="60"/>
      <rect x="590" y="500" width="12" height="60"/>
      <rect x="860" y="500" width="12" height="60"/>
      <rect x="1110" y="500" width="12" height="60"/>
    </g>
  </g>

</svg>

<?php if ($connection !== '') { ?>
<div class="client-ip" tabindex="0"><?= $connection ?><span class="client-ip__address">client IP: <?= $clientIP ?></span></div>
<?php } ?>

</body>
</html>
