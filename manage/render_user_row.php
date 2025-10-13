<tr>
    <td>
        <?php if ($photo): ?>
            <img src="data:image/jpeg;base64,<?= $photo ?>" alt="User Photo" style="width:35px;height:35px;border-radius:50%;" />
        <?php else: ?>
            <img src="https://ui-avatars.com/api/?name=<?= urlencode($cn); ?>" alt="Default Avatar" style="width:35px;height:35px;border-radius:50%;" />
        <?php endif; ?>
    </td>
    <td><?= $cn ?></td>
    <td><?= $uid ?></td>
    <td><?= $mail ?></td>
    <td><?= $mobile ?></td>
    <td><?= $title ?></td>
    <td><?= $o ?></td>
    <td>
        <?php if (!empty($aliases) && is_array($aliases) && isset($aliases['count']) && $aliases['count'] > 0): ?>
            <?php for ($j = 0; $j < $aliases['count']; $j++): ?>
                <span class='single-alias'><?= htmlspecialchars($aliases[$j]) ?></span>
            <?php endfor; ?>
        <?php else: ?>
            N/A
        <?php endif; ?>
    </td>
    <td>
        <?= $locked ? 'Locked' : 'Active' ?>
    </td>
    <td>
        <?= $quota ?>
    </td>
    <?php if (check_action_access()): ?>
        <td class="text-center">
            <div class="btn-group">
                <!-- action buttons here -->
            </div>
        </td>
    <?php endif; ?>
</tr>
