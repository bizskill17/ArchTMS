/* Analytics for the FMS project dashboard. No external chart library required. */
(function () {
  'use strict';
  const root = document.getElementById('afms-analytics');
  const table = document.getElementById('afms-project-progress-table');
  if (!root || !table) return;

  const byId = id => document.getElementById(id);
  const today = root.dataset.today;
  const fromInput = byId('afms-trend-from');
  const toInput = byId('afms-trend-to');
  const graph = byId('afms-trend-graph');
  const note = byId('afms-trend-note');
  const colors = { blue: '#3585f4', green: '#18bb75', orange: '#f59a18', grey: '#e4e9f0' };
  const rows = Array.from(table.querySelectorAll('tbody .afms-progress-row'));
  const validDate = value => /^\d{4}-\d{2}-\d{2}$/.test(value) && Number.isFinite(Date.parse(value + 'T00:00:00Z'));
  const percent = (n, total) => total ? Math.round(n * 100 / total) : 0;
  const counts = { total: rows.length, progress: 0, completed: 0, 'not-started': 0 };
  let totalTasks = 0, completedTasks = 0;
  const dates = [];

  // Include every project in the existing access-controlled dashboard, not only the current table page.
  rows.forEach(row => {
    const total = Math.max(0, Number(row.dataset.taskTotal) || 0);
    const done = Math.min(total, Math.max(0, Number(row.dataset.taskCompleted) || 0));
    totalTasks += total;
    completedTasks += done;
    counts[total > 0 && done === total ? 'completed' : done > 0 ? 'progress' : 'not-started']++;
    (row.dataset.completionDates || '').split(',')
      .filter(date => validDate(date) && date <= today)
      .slice(0, done).forEach(date => dates.push(date));
  });
  dates.sort();

  Object.keys(counts).forEach(key => {
    root.querySelector('[data-kpi="' + key + '"]').textContent = counts[key];
  });

  function pie(node, legend, parts, total) {
    let cursor = 0;
    const stops = [];
    legend.replaceChildren();
    parts.forEach(part => {
      const end = cursor + (total ? part.count / total * 100 : 0);
      if (part.count > 0 && total) stops.push(part.color + ' ' + cursor + '% ' + Math.min(100, end) + '%');
      cursor = end;
      const item = document.createElement('div');
      item.className = 'afms-analytics-legend-item';
      const swatch = document.createElement('i');
      swatch.style.setProperty('--legend-color', part.color);
      swatch.setAttribute('aria-hidden', 'true');
      const text = document.createElement('span');
      const name = document.createElement('b');
      name.textContent = part.name;
      const detail = document.createElement('small');
      detail.textContent = part.count + ' (' + percent(part.count, total) + '%)';
      text.append(name, detail);
      item.append(swatch, text);
      legend.append(item);
    });
    // Conic gradients also work for a full circle, with no artificial gap.
    node.style.background = stops.length > 1 ? 'conic-gradient(' + stops.join(', ') + ')' : stops.length ? parts.find(part => part.count > 0).color : colors.grey;
    node.setAttribute('aria-label', total ? parts.map(part => part.name + ': ' + part.count + ' (' + percent(part.count, total) + '%)').join(', ') : 'No data');
  }

  byId('afms-overall-percent').textContent = totalTasks ? percent(completedTasks, totalTasks) + '%' : '–';
  pie(byId('afms-overall-donut'), byId('afms-overall-legend'), [
    { name: 'Completed tasks', color: colors.green, count: completedTasks },
    { name: 'Remaining tasks', color: colors.grey, count: totalTasks - completedTasks }
  ], totalTasks);
  pie(byId('afms-status-pie'), byId('afms-status-legend'), [
    { name: 'In Progress', color: colors.blue, count: counts.progress },
    { name: 'Completed', color: colors.green, count: counts.completed },
    { name: 'Not Started', color: colors.orange, count: counts['not-started'] }
  ], counts.total);

  const svgNS = 'http://www.w3.org/2000/svg';
  const dayMs = 86400000;
  const asDay = date => Date.parse(date + 'T00:00:00Z') / dayMs;
  const formatDay = day => new Date(day * dayMs).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', timeZone: 'UTC' });
  function svgElement(tag, attrs, text) {
    const node = document.createElementNS(svgNS, tag);
    Object.entries(attrs || {}).forEach(([key, value]) => node.setAttribute(key, String(value)));
    if (text !== undefined) node.textContent = text;
    return node;
  }
  function emptyTrend(message) {
    const p = document.createElement('p');
    p.className = 'afms-trend-empty';
    p.textContent = message;
    graph.replaceChildren(p);
  }
  function upperBound(sorted, target) {
    let low = 0, high = sorted.length;
    while (low < high) {
      const mid = (low + high) >>> 1;
      if (sorted[mid] <= target) low = mid + 1;
      else high = mid;
    }
    return low;
  }

  function renderTrend() {
    const from = fromInput.value, to = toInput.value;
    fromInput.setCustomValidity('');
    toInput.setCustomValidity('');
    if (!validDate(from) || !validDate(to) || from > to || to > today) {
      toInput.setCustomValidity('Choose a valid date range ending no later than today.');
      emptyTrend('Choose a valid date range.');
      note.textContent = '';
      return;
    }

    const undated = Math.max(0, completedTasks - dates.length);
    note.textContent = 'Recorded task completions ÷ current total tasks.' +
      (undated ? ' ' + undated + ' completed ' + (undated === 1 ? 'task has' : 'tasks have') + ' no valid completion date.' : '');
    if (!totalTasks) { emptyTrend('No project tasks yet.'); return; }
    if (completedTasks && !dates.length) { emptyTrend('No dated completions available.'); return; }

    const firstDay = asDay(from), lastDay = asDay(to), span = Math.max(1, lastDay - firstDay);
    const dayValues = dates.map(asDay);
    const W = 420, H = 190, left = 40, right = 399, top = 14, bottom = 159;
    const x = day => left + (day - firstDay) / span * (right - left);
    const y = completion => bottom - completion / totalTasks * (bottom - top);
    const startCount = upperBound(dayValues, firstDay);
    const endCount = upperBound(dayValues, lastDay);
    const actualPercent = percent(endCount, totalTasks);
    const svg = svgElement('svg', {
      viewBox: '0 0 ' + W + ' ' + H,
      role: 'img',
      'aria-label': 'Recorded cumulative progress from ' + from + ' to ' + to + ': ' +
        percent(startCount, totalTasks) + '% to ' + actualPercent + '% (' + endCount + ' dated completions)'
    });
    svg.append(svgElement('title', {}, 'Cumulative recorded progress: ' + actualPercent + '% by ' + to));

    // Match the requested graph, but use discrete dated completions instead of interpolating invented values.
    for (let tick = 0; tick <= 100; tick += 20) {
      const yy = bottom - tick / 100 * (bottom - top);
      svg.append(svgElement('line', { x1: left, x2: right, y1: yy, y2: yy, stroke: '#e6ebf2' }));
      svg.append(svgElement('text', { x: left - 7, y: yy + 4, 'text-anchor': 'end', class: 'afms-graph-tick' }, tick + '%'));
    }

    const segments = Math.min(5, lastDay - firstDay);
    for (let tick = 0; tick <= segments; tick++) {
      const day = segments ? firstDay + Math.round((lastDay - firstDay) * tick / segments) : firstDay;
      const xx = x(day);
      svg.append(svgElement('text', {
        x: xx, y: bottom + 24, class: 'afms-graph-tick',
        'text-anchor': tick === 0 ? 'start' : tick === segments ? 'end' : 'middle'
      }, formatDay(day)));
    }

    let line = 'M ' + left + ' ' + y(startCount);
    const marks = [{ x: left, y: y(startCount), day: firstDay, count: startCount }];
    let seen = startCount;
    while (seen < endCount) {
      const day = dayValues[seen];
      const next = upperBound(dayValues, day);
      line += ' H ' + x(day) + ' V ' + y(next);
      marks.push({ x: x(day), y: y(next), day, count: next });
      seen = next;
    }
    const finalX = firstDay === lastDay ? right : x(lastDay);
    line += ' H ' + finalX;
    const area = line + ' V ' + bottom + ' H ' + left + ' Z';
    svg.append(svgElement('path', { d: area, fill: '#dbeafe', 'fill-opacity': '.65' }));
    svg.append(svgElement('path', { d: line, fill: 'none', stroke: '#2563eb', 'stroke-width': 2.5, 'stroke-linejoin': 'round', 'stroke-linecap': 'round' }));

    // Prevent numerous overlapping markers for long periods while retaining the complete path.
    if (marks.length <= 25) marks.forEach(mark => {
      const point = svgElement('circle', { cx: mark.x, cy: mark.y, r: 3, fill: '#2563eb' });
      point.append(svgElement('title', {}, formatDay(mark.day) + ': ' + percent(mark.count, totalTasks) + '% (' + mark.count + ' tasks)'));
      svg.append(point);
    });
    const finalPoint = svgElement('circle', { cx: finalX, cy: y(endCount), r: 4, fill: '#2563eb', stroke: '#ffffff', 'stroke-width': '1.5' });
    finalPoint.append(svgElement('title', {}, formatDay(lastDay) + ': ' + actualPercent + '%'));
    svg.append(finalPoint);
    const badgeY = y(endCount) < top + 23 ? y(endCount) + 9 : y(endCount) - 27;
    svg.append(svgElement('rect', { x: right - 49, y: badgeY, width: 49, height: 21, rx: 8, fill: '#2563eb' }));
    svg.append(svgElement('text', { x: right - 24.5, y: badgeY + 14, 'text-anchor': 'middle', fill: '#fff', 'font-size': 12, 'font-weight': 700 }, actualPercent + '%'));
    graph.replaceChildren(svg);
  }

  fromInput.addEventListener('change', renderTrend);
  toInput.addEventListener('change', renderTrend);
  renderTrend();
})();
