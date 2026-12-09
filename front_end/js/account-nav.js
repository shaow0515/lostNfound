(() => {
  const root = new URL('../../', document.currentScript.src);
  const accountLink = document.querySelector('[data-account-link]');
  const claimsLink = document.querySelector('[data-claims-nav]');
  fetch(new URL('public/session-status.php', root), {
    credentials: 'same-origin',
    cache: 'no-store'
  })
    .then((response) => response.ok ? response.json() : null)
    .then((session) => {
      if (claimsLink) claimsLink.hidden = !!session?.isAdmin;
      if (session?.isAdmin) {
        const unclaimedUrl = new URL('public/unclaimed-items', root).href;
        document.querySelectorAll('[data-admin-unclaimed-label]').forEach((link) => {
          link.href = unclaimedUrl;
          link.textContent = link.dataset.adminUnclaimedLabel;
        });
      }
      if (!accountLink || !session || !session.signedIn) return;
      accountLink.textContent = 'Profile';
      const profileUrl = new URL('public/team/index.php', root);
      const allowedRoutes = ['profile', 'account', 'notifications', 'admin/dashboard', 'admin/users'];
      profileUrl.searchParams.set('route', allowedRoutes.includes(session.profileRoute) ? session.profileRoute : 'profile');
      accountLink.href = profileUrl.href;
    })
    .catch(() => { if (claimsLink) claimsLink.hidden = false; })
    .finally(() => { if (accountLink) accountLink.hidden = false; });
})();
