<p>Handlers declare their contract in a docblock:</p>
<pre>
/**
 * @bidirekt rest provides GET /health
 * @bidirekt response 200
 */
</pre>
<?php

/**
 * @bidirekt rest provides GET /pets
 * @bidirekt response 200
 */
function listPets(): void {}
