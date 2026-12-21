(() => {
  const variants = [
    { text: 'Próximamente', typeface: 'heading', language: 'es' },
    { text: 'Coming Soon', typeface: 'body', language: 'en' },
    { text: 'Próximamente', typeface: 'body', language: 'es' },
    { text: 'Coming Soon', typeface: 'heading', language: 'en' }
  ].map((variant) => ({ ...variant, letters: Array.from(variant.text) }));
  const message = document.getElementById('message');
  const typedText = document.getElementById('typed-text');
  const motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
  const TYPE_DELAY = 100;
  const DELETE_DELAY = 60;
  const HOLD_DELAY = 1800;
  const GAP_DELAY = 320;
  const REDUCED_DELAY = 4000;
  let variantIndex = 0;
  let position = 0;
  let phase = 'typing';
  let timer;
  let started = false;

  function render() {
    const variant = variants[variantIndex];
    message.dataset.typeface = variant.typeface;
    message.dataset.phase = phase;
    typedText.lang = variant.language;
    typedText.textContent = variant.letters.slice(0, position).join('');
  }

  function schedule(delay) {
    window.clearTimeout(timer);
    if (!document.hidden) timer = window.setTimeout(tick, delay);
  }

  function tick() {
    if (motionPreference.matches) {
      variantIndex = (variantIndex + 1) % variants.length;
      position = variants[variantIndex].letters.length;
      phase = 'reduced';
      render();
      schedule(REDUCED_DELAY);
      return;
    }

    if (phase === 'gap') {
      variantIndex = (variantIndex + 1) % variants.length;
      position = 0;
      phase = 'typing';
      render();
      schedule(TYPE_DELAY);
      return;
    }

    if (phase === 'holding') phase = 'deleting';
    if (phase === 'typing') {
      position += 1;
      if (position === variants[variantIndex].letters.length) {
        phase = 'holding';
        render();
        schedule(HOLD_DELAY);
      } else {
        render();
        schedule(TYPE_DELAY);
      }
    } else if (phase === 'deleting') {
      position -= 1;
      if (position === 0) phase = 'gap';
      render();
      schedule(position === 0 ? GAP_DELAY : DELETE_DELAY);
    }
  }

  function restart() {
    if (!started) return;
    position = motionPreference.matches ? variants[variantIndex].letters.length : 0;
    phase = motionPreference.matches ? 'reduced' : 'typing';
    render();
    schedule(motionPreference.matches ? REDUCED_DELAY : 400);
  }

  document.addEventListener('visibilitychange', () => {
    if (!started) return;
    window.clearTimeout(timer);
    if (!document.hidden) schedule(motionPreference.matches ? REDUCED_DELAY : TYPE_DELAY);
  });
  motionPreference.addEventListener('change', restart);
  window.addEventListener('pagehide', () => window.clearTimeout(timer));
  window.addEventListener('pageshow', () => {
    if (started) schedule(motionPreference.matches ? REDUCED_DELAY : TYPE_DELAY);
  });

  const fontsReady = document.fonts
    ? Promise.all([
        document.fonts.load('700 72px "Instrument Sans"'),
        document.fonts.load('400 72px "Chivo Mono"')
      ])
    : Promise.resolve();
  fontsReady.catch(() => {}).then(() => {
    started = true;
    restart();
  });
})();
