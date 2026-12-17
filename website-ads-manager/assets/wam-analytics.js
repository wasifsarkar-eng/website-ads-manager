(() => {
  const impressions = new Set();
  const track = (ad, event) => {
    const adId = ad.dataset.wamAd;
    if (!adId || (event === 'impression' && impressions.has(adId))) return;
    if (event === 'impression') impressions.add(adId);
    const body = new URLSearchParams({ action: 'wam_track_ad', event, ad_id: adId });
    if (navigator.sendBeacon) navigator.sendBeacon(wamAnalytics.url, body);
    else fetch(wamAnalytics.url, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body });
  };
  document.querySelectorAll('.wam-ad[data-wam-ad]').forEach((ad) => {
    ad.addEventListener('click', () => track(ad, 'click'));
    new IntersectionObserver((entries, observer) => entries.forEach((entry) => {
      if (entry.isIntersecting) { track(ad, 'impression'); observer.unobserve(ad); }
    }), { threshold: 0.5 }).observe(ad);
  });
})();
