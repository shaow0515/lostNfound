(() => {
  const form = document.querySelector('#reset-exchange');
  if (!form || !window.location.hash) return;
  const token = window.location.hash.slice(1);
  history.replaceState(null, '', window.location.pathname + window.location.search);
  if (!/^[a-f0-9]{64}$/.test(token)) return;
  form.elements.token.value = token;
  form.submit();
})();
