<?php
require_once __DIR__ . '/includes/auth.php';
$loggedIn = !empty($_SESSION['user_id']);
$isOwner = $loggedIn && ($_SESSION['role'] ?? '') === 'owner'; // owners cannot open matches.php
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#000000">
  <meta name="description" content="Connect Sri Lankan business owners and investors through trusted, relevant opportunities.">
  <title>Bussinessmen.lk | Local vision, shared growth</title>
  <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,300;6..72,400&family=Manrope:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/premium.css?v=19">
  <link rel="stylesheet" href="assets/css/luxe.css?v=19">
  <link rel="stylesheet" href="assets/css/boardroom.css?v=21">
  <link rel="stylesheet" href="assets/css/herocards.css?v=22">
</head>
<body class="home">

<header class="glass nav"><a class="brand" href="index.php">Bussinessmen.lk</a><button class="menu" type="button" aria-expanded="false">Menu</button><nav><a href="#how">How it works</a><?php if (!$isOwner): ?><a href="matches.php">Opportunities</a><?php endif; ?><?php if (!$loggedIn): ?><a href="login.php">Log in</a><?php endif; ?><a class="btnx" href="<?= $loggedIn ? "dashboard.php" : "register.php" ?>"><?= $loggedIn ? "Dashboard" : "Join" ?></a></nav></header>
<section id="walk" data-frames="96" aria-label="Two business people walking towards you"><div class="pin"><canvas></canvas><div class="walktext"><h2>Meet your next business partner</h2><p>Business owners and investors across Sri Lanka, matched with reasons you can read.</p><a class="btnx" href="<?= $loggedIn ? 'dashboard.php' : 'register.php' ?>"><?= $loggedIn ? 'Open dashboard' : 'Create your profile' ?></a><small>Scroll to watch them walk in</small></div><div class="fx" aria-hidden="true"></div><div class="hc">
<article><div class="top"><svg class="ringx" viewBox="0 0 58 58" aria-hidden="true"><circle cx="29" cy="29" r="24"/><circle class="v" cx="29" cy="29" r="24"/></svg><div><h3>85% match</h3><p>Example score, with the reasons shown.</p></div></div></article>
<article><h3>Private until you agree</h3><p>Contact details are shared only when both sides say yes.</p></article>
<article><h3>Three steps to meet</h3><p>Create a profile, compare matches, request to connect.</p><div class="steps" aria-hidden="true"><b></b><i></i><b></b><i></i><b></b></div></article>
</div><div class="deck">
<<?= $loggedIn ? 'div' : 'a href="register.php"' ?> class="fc" data-at=".12" data-side="-1" style="--x:3%;--y:14%"><h3>Have a business idea?</h3><p>Create a listing and let investors find you.</p></<?= $loggedIn ? 'div' : 'a' ?>>
<<?= $loggedIn ? 'div' : 'a href="register.php"' ?> class="fc" data-at=".3" data-side="1" style="--x:73%;--y:18%"><h3>Ready to invest?</h3><p>Set your budget and see the businesses that fit.</p></<?= $loggedIn ? 'div' : 'a' ?>>
<div class="fc" data-at=".48" data-side="-1" style="--x:3%;--y:47%"><h3><span class="count" data-to="85">0</span>% match</h3><p>Example score, with the reasons shown.</p><i class="bar"></i></div>
<div class="fc" data-at=".66" data-side="1" style="--x:73%;--y:50%"><h3>Your contacts stay private</h3><p>They are shared only when both sides agree.</p></div>
<a class="btnx go" data-at=".84" data-side="0" href="<?= $isOwner ? 'dashboard.php' : 'matches.php' ?>"><?= $isOwner ? 'Open dashboard' : 'Explore matches' ?></a>
</div></div></section>
<main>
<section class="hero"><div><h1>Small capital meets big local ideas.</h1><p>Sri Lankan business owners and small investors find each other, see why they match, and connect with consent.</p>
 <a class="btnx" href="<?= $loggedIn ? "dashboard.php" : "register.php" ?>"><?= $loggedIn ? "Open dashboard" : "Create your profile" ?></a> <?php if (!$isOwner): ?><a class="btnx ghost" href="matches.php">Explore matches</a><?php endif; ?></div>
 <div class="island"><canvas id="lk" role="img" aria-label="3D map of Sri Lanka showing business cities. Drag to rotate."></canvas>
<p id="lkinfo" aria-live="polite"></p><div id="lkcities"></div></div>
</section>
<section class="boardroom"><h2>Sri Lankan industries worth backing</h2>
<div class="scene"><div class="world">
  <div class="halo"></div>
  <img class="host" src="assets/img/table-man.webp" width="550" height="880" alt="A businessman presenting Sri Lankan industries at his table" loading="lazy">
  <div class="desk" aria-hidden="true"><i class="top"></i><i class="front"></i></div>
  <article class="ind ind1" tabindex="0"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19C5 9 11 4 20 4c0 10-6 15-15 15zm0 0 9-9"/></svg><h3>Ceylon tea</h3><p>Estates, blending and export brands</p></article>
  <article class="ind ind2" tabindex="0"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 21 16 5m-6 17L20 6M5 8h6M8 5v6"/></svg><h3>Spices</h3><p>Cinnamon, pepper and cloves</p></article>
  <article class="ind ind3" tabindex="0"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m8 4-5 4 3 4 2-1v9h8v-9l2 1 3-4-5-4c-1 3-7 3-8 0z"/></svg><h3>Apparel</h3><p>Garment workshops and local fashion</p></article>
  <article class="ind ind4" tabindex="0"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4h10l4 6-9 11-9-11zM3 10h18M9 10l3 11 3-11-3-6z"/></svg><h3>Gems and jewellery</h3><p>Cutting, design and retail</p></article>
  <article class="ind ind5" tabindex="0"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-6.5 7-12a7 7 0 0 0-14 0c0 5.500 7 12 7 12z"/><circle cx="12" cy="9" r="2.500"/></svg><h3>Tourism</h3><p>Homestays, tours and food</p></article>
  <article class="ind ind6" tabindex="0"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11H4zM2 20h20M10 8l-3 2.500 3 2.500m4-5 3 2.500-3 2.500"/></svg><h3>IT services</h3><p>Software and digital startups</p></article>
  <article class="ind ind7" tabindex="0"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12c4-7 11-7 15 0-4 7-11 7-15 0zm15 0 4-5v10zM8 11h.01"/></svg><h3>Fisheries</h3><p>Catch, cold storage and processing</p></article>
  <article class="ind ind8" tabindex="0"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M9 11h.01M15 11h.01M12 15h.01M12 5c1-2 3-3 5-2"/></svg><h3>Coconut</h3><p>Oil, coir and food products</p></article>
</div></div></section>
<section class="try"><div class="stage"><div class="glass card tilt"><h2>Try the match score</h2><div class="ring" id="ring"><output id="score">85</output></div><p id="verdict" aria-live="polite">Strong Match</p><label><input type="checkbox" data-w="30" checked><span>Amount fits budget</span><b>30</b></label><label><input type="checkbox" data-w="25" checked><span>Business category</span><b>25</b></label><label><input type="checkbox" data-w="20" checked><span>Product category</span><b>20</b></label><label><input type="checkbox" data-w="15" ><span>District</span><b>15</b></label><label><input type="checkbox" data-w="10" checked><span>Business stage</span><b>10</b></label></div></div></section>
<section id="how"><h2>Three steps to an introduction</h2><div class="stack">
 <div class="slot"><article class="glass"><h3>1. Create a profile</h3><p>Describe your business idea, or set your budget and preferences.</p></article></div>
 <div class="slot"><article class="glass"><h3>2. Compare matches</h3><p>Filter listings and read the reasons behind each score.</p></article></div>
 <div class="slot"><article class="glass"><h3>3. Request to connect</h3><p>Contact details stay protected until both sides agree.</p></article></div></div></section>
<section class="glass fee"><div><h2>See the proposed 2% fee</h2><p>A calculation only. No money is collected or held.</p></div>
 <div><label for="amt">Investment amount (LKR)</label><input id="amt" type="number" min="0" step="1000" value="100000"><p class="big" id="fee">LKR 2,000</p></div></section>
</main>
<footer>Bussinessmen.lk introduces people. It does not guarantee investment or profit. University of Vavuniya, Software Engineering Project.</footer>
<script src="assets/js/premium.js?v=15"></script>
<script src="assets/js/lk3d.js?v=13"></script>
<script src="assets/js/scrollwalk.js?v=22"></script>
<script src="assets/js/herocards.js?v=22"></script>
<script src="assets/js/luxe.js?v=17"></script>
</body>
</html>
