// Heartbeat + Who's Online widget
(function(){
  const widget = document.getElementById('onlineUsers');
  function tick(){
    fetch('api/presence.php?page=' + encodeURIComponent(location.pathname.split('/').pop()))
      .then(r=>r.json()).then(j=>{
        if(!widget || !j.online_users) return;
        widget.innerHTML = j.online_users.map(u=>{
          const dot = u.seconds_ago < 120 ? 'green' : 'gray';
          return `<div class="online-row">
            <div class="avatar sm">${u.initials||''}</div>
            <div class="meta">
              <div><span class="online-dot ${dot}"></span><strong>${u.name}</strong></div>
              <div class="page">${u.current_page||'—'} · ${u.seconds_ago < 60 ? 'now' : Math.floor(u.seconds_ago/60)+'m ago'}</div>
            </div></div>`;
        }).join('') || '<div class="text-muted small">No one online</div>';
      }).catch(()=>{});
  }
  tick();
  setInterval(tick, 30000);

  // Activity feed refresh
  const feed = document.getElementById('activityFeed');
  function refreshFeed(){
    if(!feed) return;
    fetch('api/presence.php?activity=1').then(r=>r.json()).then(j=>{
      if(!j.activity) return;
      feed.innerHTML = j.activity.map(a=>`
        <div class="activity-row">
          <div class="avatar sm">${a.initials||'?'}</div>
          <div class="text"><strong>${a.user||'Unknown'}</strong> ${a.action.toLowerCase()} ${a.table_name} #${a.record_id}</div>
          <div class="when">${a.ago}</div>
        </div>`).join('') || '<div class="text-muted small">No recent activity</div>';
    }).catch(()=>{});
  }
  refreshFeed();
  setInterval(refreshFeed, 60000);
})();
