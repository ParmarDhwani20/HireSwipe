<?php $s = ['pending' => ['Pending', ''], 'accepted' => ['Accepted', 'green'], 'declined' => ['Declined', 'grey'], 'interview' => ['Interview ready', 'green'], 'closed' => ['Job closed', 'grey']][$status] ?>
<span class="tag <?= $s[1] ?>"><?= $s[0] ?></span>
