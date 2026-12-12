(() => {
  const bell = document.querySelector('.tulfms-pass-subnav [data-notification-bell]') ||
    document.querySelector('[data-notification-bell]');
  const count = bell?.querySelector('[data-notification-count]');
  const centre = document.querySelector('[data-notification-centre]');

  const request = async (url, options = {}) => {
    const response = await fetch(url, {credentials: 'same-origin', ...options});
    let payload;
    try { payload = await response.json(); } catch { throw new Error('The notification service returned an unexpected response.'); }
    if (!response.ok || payload.status !== 'S') { throw new Error(payload.message || 'The notification request could not be completed.'); }
    return payload;
  };

  const updateUnreadCount = async () => {
    if (!bell || !count) return;
    try {
      const payload = await request(bell.dataset.unreadUrl);
      const unread = Number(payload.data?.unreadCount || 0);
      count.textContent = unread > 99 ? '99+' : String(unread);
      count.hidden = unread < 1;
      bell.setAttribute('aria-label', unread ? `Notifications (${unread} unread)` : 'Notifications');
    } catch { count.hidden = true; }
  };

  updateUnreadCount();
  if (!centre) return;

  const list = centre.querySelector('[data-notification-list]');
  const pagination = centre.querySelector('[data-notification-pagination]');
  const feedback = centre.querySelector('[data-notification-feedback]');
  const status = centre.querySelector('[data-notification-status]');
  const markAll = centre.querySelector('[data-mark-all]');
  const csrf = centre.querySelector('input[name="csrf"]')?.value;
  let currentPage = 1;

  const showError = message => {
    feedback.hidden = false;
    feedback.textContent = message;
  };
  const formatTime = value => {
    if (!value) return 'Unknown time';
    const date = new Date(value.replace(' ', 'T'));
    return Number.isNaN(date.valueOf()) ? value : new Intl.DateTimeFormat('en-MY', {dateStyle: 'medium', timeStyle: 'short'}).format(date);
  };
  const button = (label, className = '') => {
    const element = document.createElement('button');
    element.type = 'button';
    element.textContent = label;
    if (className) element.className = className;
    return element;
  };
  const emptyState = () => {
    const empty = document.createElement('div');
    empty.className = 'notification-empty';
    empty.innerHTML = '<h2>You are all caught up</h2><p>New TULFMS updates will appear here.</p>';
    return empty;
  };
  const post = async (url, fields) => request(url, {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'},
    body: new URLSearchParams({...fields, csrf}),
  });
  const markOne = async (notification, row, action) => {
    row.querySelector('.notification-item-error')?.remove();
    const restoreFocus = document.activeElement === action;
    action.disabled = true;
    try {
      await post(centre.dataset.readUrl, {notificationId: notification.notificationId, requestID: `read-${notification.notificationId}`});
      row.classList.remove('unread');
      row.querySelector('.notification-meta').textContent = 'Read';
      action.remove();
      if (restoreFocus && document.activeElement === document.body) {
        row.focus();
      }
      updateUnreadCount();
    } catch (error) {
      action.disabled = false;
      const message = document.createElement('div');
      message.className = 'notification-feedback notification-item-error';
      message.setAttribute('role', 'alert');
      row.append(message);
      message.textContent = error.message;
      if (restoreFocus && document.activeElement === document.body) {
        action.focus();
      }
    }
  };
  const render = payload => {
    list.replaceChildren();
    list.setAttribute('aria-busy', 'false');
    const notifications = payload.data || [];
    // The current page can contain only read entries while a later page has
    // unread entries, so leave the action available and let the server report
    // a zero-update result when appropriate.
    markAll.disabled = false;
    if (!notifications.length) {
      list.append(emptyState());
    } else {
      notifications.forEach(notification => {
        const row = document.createElement('article');
        row.tabIndex = -1;
        row.className = `notification-item${notification.readAt ? '' : ' unread'}`;
        const copy = document.createElement('div');
        copy.className = 'notification-copy';
        const meta = document.createElement('div');
        meta.className = 'notification-meta';
        if (!notification.readAt) {
          const indicator = document.createElement('span');
          indicator.className = 'notification-indicator';
          indicator.textContent = 'Unread';
          meta.append(indicator);
        } else { meta.textContent = 'Read'; }
        const title = document.createElement('h2');
        title.textContent = notification.title;
        const message = document.createElement('p');
        message.textContent = notification.message;
        copy.append(meta, title, message);
        const side = document.createElement('div');
        side.className = 'notification-side';
        const time = document.createElement('time');
        time.dateTime = notification.createdAt || '';
        time.textContent = formatTime(notification.createdAt || notification.deliveredAt);
        side.append(time);
        if (!notification.readAt) {
          const action = button('Mark as read', 'notification-action');
          action.addEventListener('click', () => markOne(notification, row, action));
          side.append(action);
        }
        row.append(copy, side);
        list.append(row);
      });
    }
    const page = payload.pagination?.page || 1;
    const pages = payload.pagination?.pages || 1;
    pagination.replaceChildren();
    pagination.hidden = pages < 2;
    if (pages > 1) {
      const previous = button('Previous');
      previous.disabled = page <= 1;
      previous.addEventListener('click', () => load(page - 1));
      const label = document.createElement('span');
      label.textContent = `Page ${page} of ${pages}`;
      const next = button('Next');
      next.disabled = page >= pages;
      next.addEventListener('click', () => load(page + 1));
      pagination.append(previous, label, next);
    }
  };
  const load = async (page = 1) => {
    currentPage = page;
    feedback.hidden = true;
    markAll.disabled = true;
    list.setAttribute('aria-busy', 'true');
    list.replaceChildren(Object.assign(document.createElement('div'), {className: 'notification-loading', textContent: 'Loading notifications…'}));
    try {
      const separator = centre.dataset.historyUrl.includes('?') ? '&' : '?';
      render(await request(`${centre.dataset.historyUrl}${separator}page=${page}&limit=20`));
    } catch (error) {
      list.setAttribute('aria-busy', 'false');
      list.replaceChildren();
      showError(error.message);
    }
  };
  markAll.addEventListener('click', async () => {
    feedback.hidden = true;
    status.textContent = '';
    markAll.disabled = true;
    try {
      const payload = await post(centre.dataset.readAllUrl, {requestID: `read-all-${Date.now()}`});
      status.textContent = payload.data.markedRead
        ? 'All notifications are read.'
        : 'There were no unread notifications.';
      await Promise.all([load(currentPage), updateUnreadCount()]);
    } catch (error) {
      showError(error.message);
      markAll.disabled = false;
    }
  });
  load();
})();
