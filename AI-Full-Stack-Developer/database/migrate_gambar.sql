-- Memasang foto roti (file ada di folder uploads/) ke tiap rasa. Opsional dan aman diulang.
-- Tanpa SQL ini pun website memakai uploads/<nama-rasa>.jpg secara otomatis.
UPDATE flavors SET image='original.jpg'       WHERE name='Original'       AND (image IS NULL OR image='');
UPDATE flavors SET image='vanilla.jpg'        WHERE name='Vanilla'        AND (image IS NULL OR image='');
UPDATE flavors SET image='cokelat.jpg'        WHERE name='Cokelat'        AND (image IS NULL OR image='');
UPDATE flavors SET image='keju.jpg'           WHERE name='Keju'           AND (image IS NULL OR image='');
UPDATE flavors SET image='pandan-butter.jpg'  WHERE name='Pandan Butter'  AND (image IS NULL OR image='');
UPDATE flavors SET image='pandan-cokelat.jpg' WHERE name='Pandan Cokelat' AND (image IS NULL OR image='');
