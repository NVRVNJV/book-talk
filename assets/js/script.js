(() => {
  const form = document.getElementById('commentform');
  const respond = document.getElementById('respond');
  const parentInput = document.getElementById('comment_parent');
  const list = document.getElementById('comment-list');
  const title = document.getElementById('reply-title');
  const submit = document.getElementById('submit');
  const cancel = form?.querySelector('[data-action="cancel-reply"]');
  let activeReply;

  if (form && respond && parentInput) {
    const originalPosition = document.createComment('Book Talk comment form');
    respond.before(originalPosition);
    const authorInput = form.querySelector('#author');
    const emailInput = form.querySelector('#email');
    const textInput = form.querySelector('#comment');
    const options = Array.from(form.querySelectorAll('.rating-option'));
    const ratingValue = form.querySelector('.rating-value');
    const syncRating = () => {
      const selected = form.querySelector('input[name="btf_rating"]:checked');
      const rating = selected ? Number(selected.value) : 0;
      options.forEach(option => { option.dataset.filled = String(Number(option.querySelector('input').value) <= rating); });
      if (ratingValue) ratingValue.textContent = rating ? `${rating}/5 estrellas` : 'Sin valoración';
    };
    form.addEventListener('change', syncRating);
    form.querySelector('[data-action="clear-rating"]')?.addEventListener('click', () => {
      options.forEach(option => { option.querySelector('input').checked = false; });
      syncRating();
    });
    syncRating();

    const closeReply = (focus = false) => {
      originalPosition.after(respond);
      parentInput.value = '0';
      respond.classList.remove('reply-form');
      if (title) { title.textContent = ''; title.hidden = true; }
      if (cancel) cancel.hidden = true;
      if (submit) submit.textContent = 'Publicar comentario';
      if (activeReply) {
        activeReply.setAttribute('aria-expanded', 'false');
        if (focus) activeReply.focus();
      }
      activeReply = undefined;
    };
    const openReply = button => {
      if (activeReply === button) { closeReply(true); return; }
      if (activeReply) activeReply.setAttribute('aria-expanded', 'false');
      activeReply = button;
      parentInput.value = button.dataset.commentId;
      const actions = button.closest('.comment-actions');
      actions.after(respond);
      respond.classList.add('reply-form');
      if (title) {
        title.textContent = '';
        const recipient = document.createElement('a');
        recipient.href = `#comment-${button.dataset.commentId}`;
        recipient.textContent = button.dataset.author;
        title.append('En respuesta a ', recipient);
        title.hidden = false;
      }
      if (cancel) cancel.hidden = false;
      if (submit) submit.textContent = 'Publicar respuesta';
      button.setAttribute('aria-expanded', 'true');
      const focusTarget = authorInput && !authorInput.value ? authorInput : emailInput && !emailInput.value ? emailInput : textInput;
      focusTarget?.focus();
    };
    list?.addEventListener('click', event => {
      const button = event.target.closest('[data-action="reply"]');
      if (!button || !list.contains(button)) return;
      event.preventDefault();
      openReply(button);
    });
    cancel?.addEventListener('click', event => { event.preventDefault(); closeReply(true); });
    form.addEventListener('keydown', event => {
      if (event.key === 'Escape' && parentInput.value !== '0') { event.preventDefault(); closeReply(true); }
    });
    form.addEventListener('submit', event => {
      for (const input of [authorInput, emailInput, textInput].filter(Boolean)) {
        input.value = input.value.trim();
        input.setCustomValidity(input.value ? '' : 'Completá este campo.');
        if (!input.reportValidity()) { event.preventDefault(); return; }
      }
    });
    [authorInput, emailInput, textInput].filter(Boolean).forEach(input => input.addEventListener('input', () => input.setCustomValidity('')));
    if (parentInput.value !== '0') {
      const target = list?.querySelector(`[data-comment-id="${Number(parentInput.value)}"]`);
      if (target) openReply(target);
    }
  }

  // Refresh the public average even when a page cache serves older HTML.
  const ratingBlock = document.querySelector('.book-rating[data-post-id]');
  if (ratingBlock && window.BookTalk?.ajaxUrl) {
    const refresh = async () => {
      try {
        const url = new URL(window.BookTalk.ajaxUrl, window.location.href);
        url.searchParams.set('action', 'btf_rating_summary');
        url.searchParams.set('post_id', ratingBlock.dataset.postId);
        const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
        if (!response.ok) return;
        const result = await response.json();
        if (!result.success) return;
        const { count, average } = result.data;
        const score = ratingBlock.querySelector('.book-rating-score');
        const label = ratingBlock.querySelector('.book-rating-count');
        if (score) score.textContent = count ? `${new Intl.NumberFormat(document.documentElement.lang || 'es', { minimumFractionDigits: 1, maximumFractionDigits: 1 }).format(average)}/5 estrellas` : '—/5 estrellas';
        if (label) label.textContent = count ? `${count} ${count === 1 ? 'valoración' : 'valoraciones'}` : 'Sin valoraciones todavía';
      } catch { /* Keep the valid server-rendered summary when offline. */ }
    };
    refresh();
    window.addEventListener('pageshow', event => { if (event.persisted) refresh(); });
  }
})();

