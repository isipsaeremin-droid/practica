function apiPost(url, data) {
  var fd = new FormData();
  Object.keys(data).forEach(function(k){ fd.append(k, data[k]); });
  return fetch(url, { method:'POST', body:fd }).then(function(r){ return r.json(); });
}
function apiGet(url) {
  return fetch(url).then(function(r){ return r.json(); });
}

function initNavbar() {
  var page = window.NAV_PAGE || '';
  document.querySelectorAll('.nav-link-item[data-page]').forEach(function(li){
    if (li.dataset.page === page) li.classList.add('active');
  });

  apiGet('api/auth.php?action=check').then(function(res){
    var btnLogin    = document.getElementById('nav-btn-login');
    var btnRegister = document.getElementById('nav-btn-register');
    var btnCabinet  = document.getElementById('nav-btn-cabinet');

    if (res.logged_in) {
      if (btnLogin)    btnLogin.style.display    = 'none';
      if (btnRegister) btnRegister.style.display = 'none';
      if (btnCabinet)  btnCabinet.style.display  = 'flex';
    } else {
      if (btnCabinet) btnCabinet.style.display = 'none';
    }
  }).catch(function(){});
}

var CALENDARIFIC_KEY = 'YOUR_API_KEY';

var MONTH_NAMES_RU = [
  'Январь','Февраль','Март','Апрель','Май','Июнь',
  'Июль','Август','Сентябрь','Октябрь','Ноябрь','Декабрь'
];

var RU_HOLIDAYS_STATIC = {
  '1-1':'Новый год','1-2':'Новогодние каникулы','1-3':'Новогодние каникулы',
  '1-4':'Новогодние каникулы','1-5':'Новогодние каникулы','1-6':'Новогодние каникулы',
  '1-7':'Рождество Христово','1-8':'Новогодние каникулы',
  '2-23':'День защитника Отечества','3-8':'Международный женский день',
  '5-1':'Праздник Весны и Труда','5-9':'День Победы',
  '6-12':'День России','11-4':'День народного единства'
};

var calState   = { year: new Date().getFullYear(), month: new Date().getMonth() };
var holCache   = {};

function buildCalendar(containerId) {
  if (!document.getElementById(containerId)) return;

  var hdr = document.getElementById('cal-month-name');
  if (hdr && !hdr.dataset.ready) {
    hdr.dataset.ready = '1';
    hdr.innerHTML =
      '<button class="cal-nav-btn" id="cal-prev">←</button>' +
      '<span id="cal-month-label"></span>' +
      '<button class="cal-nav-btn" id="cal-next">→</button>';
    document.getElementById('cal-prev').addEventListener('click', function(){
      calState.month--;
      if (calState.month < 0){ calState.month = 11; calState.year--; }
      renderCalendar(containerId);
    });
    document.getElementById('cal-next').addEventListener('click', function(){
      calState.month++;
      if (calState.month > 11){ calState.month = 0; calState.year++; }
      renderCalendar(containerId);
    });
  }
  renderCalendar(containerId);
}

function renderCalendar(containerId) {
  var container = document.getElementById(containerId);
  if (!container) return;

  var y = calState.year, m = calState.month;
  var now = new Date(), today = now.getDate();
  var isCur = (y === now.getFullYear() && m === now.getMonth());
  var total = new Date(y, m+1, 0).getDate();
  var first = (new Date(y, m, 1).getDay() + 6) % 7;

  var lbl = document.getElementById('cal-month-label');
  if (lbl) lbl.textContent = MONTH_NAMES_RU[m] + ' ' + y;

  var prevBtn = document.getElementById('cal-prev');
  if (prevBtn) prevBtn.disabled = isCur;

  container.innerHTML = '';
  var holidays = holCache[y+'-'+(m+1)] || getStaticHolidays(m+1);

  for (var i = 0; i < first; i++) container.appendChild(document.createElement('div'));

  for (var d = 1; d <= total; d++) {
    var el = document.createElement('div');
    var past = isCur && d < today;
    var hName = holidays[d] || null;
    el.className = 'cal-day' + (past?' past':'') + (hName?' holiday':'');
    el.textContent = d;
    el.dataset.day  = d;
    el.dataset.date = y + '-' + String(m+1).padStart(2,'0') + '-' + String(d).padStart(2,'0');
    if (hName) el.title = hName;
    el.addEventListener('click', (function(el){
      return function(){
        document.querySelectorAll('#'+containerId+' .cal-day').forEach(function(x){ x.classList.remove('selected'); });
        el.classList.add('selected');
        var note = document.getElementById('holiday-note');
        if (note) note.textContent = el.classList.contains('holiday') ? 'В праздничные дни скидка 15%' : '';
      };
    })(el));
    container.appendChild(el);
  }

  if (!holCache[y+'-'+(m+1)]) fetchHolidays(y, m+1, containerId);
}

function getStaticHolidays(m1) {
  var res = {};
  Object.keys(RU_HOLIDAYS_STATIC).forEach(function(k){
    var p = k.split('-');
    if (parseInt(p[0]) === m1) res[parseInt(p[1])] = RU_HOLIDAYS_STATIC[k];
  });
  return res;
}

function fetchHolidays(y, m1, containerId) {
  if (CALENDARIFIC_KEY === 'YOUR_API_KEY') return;
  var url = 'https://calendarific.com/api/v2/holidays?api_key='+CALENDARIFIC_KEY+'&country=RU&year='+y+'&month='+m1+'&type=national';
  fetch(url).then(function(r){ return r.json(); }).then(function(data){
    if (!data.response || !data.response.holidays) return;
    var days = {};
    data.response.holidays.forEach(function(h){
      var d = new Date(h.date.iso);
      if (d.getMonth()+1 === m1) days[d.getDate()] = h.name;
    });
    holCache[y+'-'+m1] = days;
    renderCalendar(containerId);
  }).catch(function(){});
}

function buildTimeGrid(containerId, hours) {
  var container = document.getElementById(containerId);
  if (!container) return;
  ['00','15','30','45'].forEach(function(min){
    hours.forEach(function(h){
      var el = document.createElement('div');
      if (h === '') { el.className = 'time-slot empty'; }
      else {
        el.className  = 'time-slot';
        el.textContent = h+':'+min;
        el.addEventListener('click', function(){
          document.querySelectorAll('.time-slot').forEach(function(x){ x.classList.remove('selected'); });
          el.classList.add('selected');
        });
      }
      container.appendChild(el);
    });
  });
}

function initServicePick() {
  document.querySelectorAll('.service-pick-grid .card-gray').forEach(function(c){
    c.addEventListener('click', function(){
      document.querySelectorAll('.service-pick-grid .card-gray').forEach(function(x){ x.classList.remove('active'); });
      c.classList.add('active');
    });
  });
}

function initBookingSubmit() {
  var btn = document.querySelector('.btn-book');
  if (!btn) return;

  apiGet('api/public.php?action=types').then(function(types){
    window._solTypes = types;
  }).catch(function(){});

  btn.addEventListener('click', function(){
    var dayEl  = document.querySelector('.cal-day.selected');
    var timeEl = document.querySelector('.time-slot.selected');
    var svcEl  = document.querySelector('.service-pick-grid .card-gray.active h3');

    if (!dayEl || !timeEl || !svcEl){
      alert('Пожалуйста, выберите дату, время и тип солярия');
      return;
    }

    var date    = dayEl.dataset.date;
    var time    = timeEl.textContent + ':00';
    var svcName = svcEl.textContent;

    var typeMap = {'Горизонтальный солярий':2,'Вертикальный солярий':1,'Турбо-солярий':3};
    var typeId  = typeMap[svcName] || 1;

    apiPost('api/cabinet.php?action=book', {
      action:'book', date:date, time:time, duration:10, type_id:typeId
    }).then(function(res){
      if (res.ok) {
        alert(res.message || 'Запись подтверждена!');
      } else {
        alert(res.error || 'Ошибка записи');
      }
    }).catch(function(){ alert('Ошибка соединения с сервером'); });
  });
}

function initReviewForm() {
  var btn = document.getElementById('review-submit-btn');
  if (!btn) return;
  btn.addEventListener('click', function(){
    var text   = (document.getElementById('r-text')  || {}).value  || '';
    var rating = (document.getElementById('r-score') || {}).value  || '';
    var name   = (document.getElementById('r-name')  || {}).value  || '';

    if (!text || !rating){ alert('Заполните все поля отзыва'); return; }

    apiPost('api/cabinet.php', { action:'review', text:text.trim(), rating:parseInt(rating) })
      .then(function(res){
        if (res.ok){
          alert('Спасибо за отзыв! После проверки он появится на сайте и вам начислят +15 минут.');
          document.getElementById('r-text').value  = '';
          document.getElementById('r-score').value = '';
          if (document.getElementById('r-name')) document.getElementById('r-name').value = '';
        } else {
          alert(res.error || 'Ошибка');
        }
      });
  });
}

function initRegisterForm() {
  var btn = document.getElementById('reg-submit-btn');
  if (!btn) return;

  var phoneInput = document.getElementById('reg-phone');
  if (phoneInput) {
    phoneInput.addEventListener('input', function(){
      var v = this.value.replace(/\D/g,'');
      if (v.length > 11) v = v.slice(0,11);
      if (v.startsWith('7') || v.startsWith('8')) {
        this.value = '+7 ('+v.slice(1,4)+') '+v.slice(4,7)+'-'+v.slice(7,9)+'-'+v.slice(9,11);
      }
    });
  }

  btn.addEventListener('click', function(){
    var name    = (document.getElementById('reg-name')    ||{}).value||'';
    var surname = (document.getElementById('reg-surname') ||{}).value||'';
    var email   = (document.getElementById('reg-email')   ||{}).value||'';
    var phone   = (document.getElementById('reg-phone')   ||{}).value||'';
    var pass    = (document.getElementById('reg-pass')    ||{}).value||'';
    var err     =  document.getElementById('reg-error');

    err.classList.remove('show');

    if (!name||!surname||!email||!phone||!pass){
      err.textContent='Заполните все поля'; err.classList.add('show'); return;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)){
      err.textContent='Некорректный email'; err.classList.add('show'); return;
    }
    if (pass.length < 6){
      err.textContent='Пароль — минимум 6 символов'; err.classList.add('show'); return;
    }

    apiPost('api/auth.php', { action:'register', name:name, surname:surname, email:email, phone:phone, password:pass })
      .then(function(res){
        if (res.ok){ window.location.href='cabinet.html'; }
        else { err.textContent = res.error||'Ошибка'; err.classList.add('show'); }
      });
  });
}

function initLoginForm() {
  var btn = document.getElementById('login-submit-btn');
  if (!btn) return;
  btn.addEventListener('click', function(){
    var email = (document.getElementById('login-email')||{}).value||'';
    var pass  = (document.getElementById('login-pass') ||{}).value||'';
    var err   =  document.getElementById('login-error');
    err.classList.remove('show');

    if (!email||!pass){ err.textContent='Введите email и пароль'; err.classList.add('show'); return; }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)){ err.textContent='Некорректный email'; err.classList.add('show'); return; }

    apiPost('api/auth.php', { action:'login', email:email, password:pass })
      .then(function(res){
        if (res.ok){ window.location.href='cabinet.html'; }
        else { err.textContent = res.error||'Ошибка'; err.classList.add('show'); }
      });
  });
  document.getElementById('login-pass').addEventListener('keydown', function(e){
    if (e.key==='Enter') document.getElementById('login-submit-btn').click();
  });
}

function initCabinet() {
  var hiEl = document.getElementById('cab-greeting');
  if (!hiEl) return;

  apiGet('api/cabinet.php?action=get').then(function(data){
    if (data.error){ window.location.href='login.html'; return; }

    var u = data.user || {};
    hiEl.textContent = 'Здравствуйте, ' + (u.name||'') + ' ' + (u.surname||'') + '!';

    var vb = document.getElementById('cab-vis-body');
    (data.visits||[]).forEach(function(v){
      var tr = document.createElement('tr');
      tr.innerHTML = '<td>'+esc(v.appointment_date)+'</td><td>'+esc(v.type_name)+'</td>'
        +'<td>'+esc(v.duration)+' мин</td><td>'+esc(v.appointment_time)+'</td>'
        +'<td class="st-ok">✓</td>';
      vb.appendChild(tr);
    });

    var ab = document.getElementById('cab-act-body');
    if (data.subscription) {
      var s = data.subscription;
      var tr = document.createElement('tr');
      tr.innerHTML = '<td>'+esc(s.time_left)+' мин</td><td>'+esc(s.valid_until)+'</td>';
      ab.appendChild(tr);
    } else {
      var tr = document.createElement('tr');
      tr.innerHTML = '<td colspan="2" style="color:#9060c0">Нет активного абонемента</td>';
      ab.appendChild(tr);
    }
  }).catch(function(){ window.location.href='login.html'; });

  var logoutBtn = document.getElementById('logout-btn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', function(){
      apiPost('api/auth.php', { action:'logout' }).then(function(){
        window.location.href='index.html';
      });
    });
  }
}

function esc(v){ return String(v||'').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

document.addEventListener('DOMContentLoaded', function(){
  initNavbar();
  buildCalendar('calendar-body');
  buildTimeGrid('time-body-1', ['10','11','12','13','14','15','16']);
  buildTimeGrid('time-body-2', ['17','18','19','20','21','22','']);
  initServicePick();
  initBookingSubmit();
  initReviewForm();
  initRegisterForm();
  initLoginForm();
  initCabinet();
});