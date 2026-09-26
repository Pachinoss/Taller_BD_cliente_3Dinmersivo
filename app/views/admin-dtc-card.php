<?php
$diagnosis = $dtcCatalog->lookup($query['codigo']);
$consultedAt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $query['consultado_en']);
?>
<article class="admin-dtc-card" data-dtc-id="<?= (int) $query['id'] ?>">
  <header><span class="admin-dtc-code"><?= htmlspecialchars($diagnosis['code'], ENT_QUOTES) ?></span><time datetime="<?= htmlspecialchars($query['consultado_en'], ENT_QUOTES) ?>"><?= $consultedAt ? $consultedAt->format('d/m/Y · H:i') : htmlspecialchars($query['consultado_en'], ENT_QUOTES) ?></time></header>
  <h3><?= htmlspecialchars($diagnosis['meaning'], ENT_QUOTES) ?></h3>
  <p class="admin-dtc-client"><strong><?= htmlspecialchars($query['nombre'], ENT_QUOTES) ?></strong><br><a href="tel:<?= htmlspecialchars($query['telefono'], ENT_QUOTES) ?>"><?= htmlspecialchars($query['telefono'], ENT_QUOTES) ?></a> · <a href="mailto:<?= htmlspecialchars($query['email'], ENT_QUOTES) ?>"><?= htmlspecialchars($query['email'], ENT_QUOTES) ?></a></p>
  <div class="admin-dtc-detail">
    <p><span>Vehículos</span><?= htmlspecialchars($query['vehiculos'] ?: 'Sin vehículo registrado', ENT_QUOTES) ?></p>
    <p><span>Diagnóstico inicial</span><?= htmlspecialchars($diagnosis['recommendation'], ENT_QUOTES) ?></p>
  </div>
  <button type="button" class="btn admin-dtc-delete" data-delete-dtc="<?= (int) $query['id'] ?>">Eliminar consulta</button>
</article>
