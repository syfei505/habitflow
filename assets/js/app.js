// =============================================
// HabitFlow - Main JavaScript
// =============================================

// --- DARK MODE ---
function toggleDark() {
  const isDark = document.body.classList.toggle('dark');
  document.cookie = `dark_mode=${isDark ? 1 : 0};path=/;max-age=31536000`;
  const icon = document.querySelector('.dark-toggle i');
  if (icon) icon.className = isDark ? 'fa fa-sun' : 'fa fa-moon';
}

// --- MODAL ---
function openModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.add('open');
}
function closeModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.remove('open');
}
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
  }
});

// --- COMPLETE HABIT (AJAX) ---
function toggleHabit(habitId, btn) {
  const isDone = btn.classList.contains('done');
  const action = isDone ? 'undo' : 'complete';
  const card = btn.closest('.habit-card');
  const fill = card?.querySelector('.prog-fill');
  const pct  = card?.querySelector('.prog-pct');

  fetch(`/habit-tracker/api/habit_action.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `habit_id=${habitId}&action=${action}`
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      btn.classList.toggle('done');
      if (fill) fill.style.width = data.done ? '100%' : '0%';
      if (pct)  pct.textContent = data.done ? '100%' : '0%';
      if (data.done && card) {
        card.style.transition = 'transform .15s';
        card.style.transform = 'scale(1.03)';
        setTimeout(() => card.style.transform = '', 200);
      }
      // Update counter
      if (data.completed_today !== undefined) {
        const counter = document.getElementById('completedToday');
        if (counter) counter.textContent = data.completed_today;
      }
    }
  })
  .catch(() => {
    // Fallback: toggle visual saja
    btn.classList.toggle('done');
  });
}

// --- FILTER HABITS ---
function filterHabits(time, btn) {
  document.querySelectorAll('.filter-pill').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  document.querySelectorAll('.habit-card[data-time]').forEach(card => {
    card.style.display = (time === 'all' || card.dataset.time === time) ? 'flex' : 'none';
  });
}

// --- COLOR PICKER ---
function selectColor(dot) {
  document.querySelectorAll('.color-dot').forEach(d => d.classList.remove('selected'));
  dot.classList.add('selected');
  const colorInput = document.getElementById('selectedColor');
  if (colorInput) colorInput.value = dot.dataset.color;
}

// --- PASSWORD STRENGTH ---
function checkStrength(val) {
  const fill = document.getElementById('strengthFill');
  if (!fill) return;
  const len = val.length;
  if (len === 0) { fill.style.width = '0'; return; }
  if (len < 6)  { fill.style.width = '30%'; fill.style.background = '#e24b4a'; }
  else if (len < 10) { fill.style.width = '60%'; fill.style.background = '#FFD6A5'; }
  else { fill.style.width = '100%'; fill.style.background = '#B8F2C8'; }
}

// --- AUTO-HIDE ALERTS ---
document.querySelectorAll('.alert').forEach(alert => {
  setTimeout(() => {
    alert.style.transition = 'opacity .5s';
    alert.style.opacity = '0';
    setTimeout(() => alert.remove(), 500);
  }, 4000);
});

// --- CONFIRM DELETE ---
function confirmDelete(msg) {
  return confirm(msg || 'Yakin ingin menghapus ini?');
}

// --- MOOD SELECT ---
function selectMood(btn, mood) {
  document.querySelectorAll('.mood-btn').forEach(b => b.classList.remove('selected'));
  btn.classList.add('selected');
  const moodInput = document.getElementById('selectedMood');
  if (moodInput) moodInput.value = mood;
  const moodMsg = document.getElementById('moodMessage');
  const emojis = { Great:'😀', Good:'🙂', Okay:'😐', Bad:'😞', Terrible:'😡' };
  if (moodMsg) moodMsg.textContent = `Mood kamu hari ini: ${mood} ${emojis[mood] || ''}`;
}

// --- NOTIFICATION ---
function requestNotification() {
  if ('Notification' in window) {
    Notification.requestPermission().then(perm => {
      if (perm === 'granted') {
        new Notification('HabitFlow ⚡', {
          body: 'Notifikasi habit aktif! Kami akan ingatkan kamu.',
          icon: '/habit-tracker/assets/images/icon.png'
        });
      }
    });
  }
}
