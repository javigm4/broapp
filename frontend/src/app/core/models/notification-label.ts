const LABELS: Record<string, string> = {
  'post.created': 'ha publicado en el grupo',
  'post.commented': 'ha comentado tu post',
  'post.liked': 'le ha dado like a tu post',
  'group.member_joined': 'se ha unido al grupo',
  'vote.created': 'ha lanzado una votación',
  'group.contract_updated': 'ha actualizado el contrato',
  'challenge.created': 'ha creado un nuevo reto',
  'challenge.completed': 'ha completado un reto',
  'album.pack_opened': 'ha abierto un sobre',
  'album.photo_added': 'ha añadido una foto al álbum',
  'album.completed': 'ha completado el álbum',
  'lost_item.reported': 'ha reportado un objeto perdido',
  'sos.triggered': 'ha activado el SOS',
  'checkers.searching': 'busca rival para una partida de Damas',
  'album.trade_proposed': 'quiere hacer un intercambio de cromos contigo',
  'album.trade_accepted': 'ha aceptado tu intercambio de cromos',
  'album.trade_declined': 'ha rechazado tu intercambio de cromos',
  'album.trade_cancelled': 'ha cancelado un intercambio de cromos',
  'report.created': 'ha enviado un reporte',
};

function actorLabel(payload: Record<string, unknown> | null): string {
  return String(payload?.['actor_nickname'] || payload?.['actor_name'] || 'Alguien').trim();
}

/** Shared by the notification list and the live realtime toast so the wording never drifts apart. */
export function notificationLabel(type: string, payload: Record<string, unknown> | null): string {
  const who = actorLabel(payload);

  if (type === 'post.created' && payload?.['is_anonymous']) {
    return 'Alguien ha subido una confesión anónima';
  }

  if (type === 'counter.entry_logged') {
    const amount = Number(payload?.['amount'] ?? 0);
    const verb = amount > 0 ? 'ha aumentado' : 'ha disminuido';
    return `${payload?.['actor_nickname'] || payload?.['actor_name'] || 'Alguien'} ${verb} "${payload?.['counter_name'] ?? 'un contador'}" en ${Math.abs(amount)}`;
  }

  if (type === 'proximity.alert') {
    return `${payload?.['other_user_name'] ?? 'Un colega'} está a menos de ${payload?.['band'] ?? '300'} m de ti`;
  }

  if (type === 'vote.created') {
    const question = String(payload?.['question'] ?? '').trim();
    return question ? `${who} ha lanzado una votación: ${question}` : `${who} ${LABELS[type]}`;
  }

  if (type === 'group.contract_updated') {
    const version = payload?.['version'] ? ` v${payload['version']}` : '';
    return `${who} ha actualizado el contrato${version}`;
  }

  if (type === 'challenge.created' || type === 'challenge.completed') {
    const title = String(payload?.['title'] ?? '').trim();
    return title ? `${who} ${LABELS[type]}: ${title}` : `${who} ${LABELS[type]}`;
  }

  if (type === 'album.pack_opened' || type === 'album.photo_added' || type === 'album.completed') {
    return `${who} ${LABELS[type]}`;
  }

  if (type === 'lost_item.reported') {
    const title = String(payload?.['title'] ?? '').trim();
    return title ? `${who} ha reportado: ${title}` : `${who} ${LABELS[type]}`;
  }

  if (type === 'sos.triggered') {
    const from = String(payload?.['triggered_by_name'] ?? 'Un colega').trim();
    const called = String(payload?.['called_name'] ?? '').trim();
    return called ? `${from} ha activado el SOS — llamando a ${called}` : `${from} ha activado el SOS`;
  }

  if (type === 'streak.at_risk') {
    const streak = Number(payload?.['streak'] ?? 0);
    const dayWord = streak === 1 ? 'día' : 'días';
    return `🔥 Tu racha de ${streak} ${dayWord} se rompe esta noche si no subes un post o una historia.`;
  }

  if (type === 'album.free_pack_ready') {
    return '🎁 Tu sobre gratis de hoy sigue sin abrir — pásate por el álbum.';
  }

  if (type === 'engagement.inactive') {
    return 'Llevas un par de días sin pasarte por aquí — tu grupo sigue vivo, échale un ojo.';
  }

  return LABELS[type] ? `${who} ${LABELS[type]}` : type;
}
