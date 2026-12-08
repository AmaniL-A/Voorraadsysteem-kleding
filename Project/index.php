
<?php
$kleding = [
    ['code' => 'KL-1001', 'naam' => 'T-shirt wit',        'aantal' => 0, 'gereserveerd' => false],
    ['code' => 'KL-1002', 'naam' => 'Spijkerbroek blauw', 'aantal' => 3, 'gereserveerd' => true],
    ['code' => 'KL-1003', 'naam' => 'Hoodie zwart',       'aantal' => 1, 'gereserveerd' => false],
    ['code' => 'KL-1004', 'naam' => 'Winterjas groen',    'aantal' => 2, 'gereserveerd' => true],
    ['code' => 'KL-1005', 'naam' => 'Sneakers grijs',     'aantal' => 5, 'gereserveerd' => false],
];
?>

<!doctype html>
<html>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body>
    <nav class="p-1.5 border-b flex items-center justify-center px-40">
      <a href="/" class="">
        <img width="100" src="logo-zadkine-200x200-1.png" />
      </a>
      <p class="font-bold uppercase text-xl grow">Warenhuis</p>
      <div class="flex items-center gap-4 mr-10">
        <a class="font-medium text-[18px]">Home</a>
        <a class="font-semibold text-[18px]">Dashboard</a>
        <a class="font-medium text-[18px]">Hertellen</a>
        <a class="px-3 py-1.5 font-medium border border-black hover:bg-black hover:text-white">Logout</a>
      </div>
    </nav>
<div class="max-w-5xl mx-auto pt-10">
        <h2 class="text-xl font-bold uppercase mb-6">Kleding</h2>
        <table class="w-full border-t border-black">
            <thead>
                <tr class="border-b border-black">
                    <th class="py-3 pr-6 text-left text-sm font-bold uppercase">Code</th>
                    <th class="py-3 pr-6 text-left text-sm font-bold uppercase">Naam</th>
                    <th class="py-3 pr-6 text-center text-sm font-bold uppercase">Aantal</th>
                    <th class="py-3 pr-6 text-left text-sm font-bold uppercase">Status</th>
                    <th class="py-3 text-right text-sm font-bold uppercase">Acties</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($kleding as $item): ?>
                    <tr class="border-b border-gray-200 hover:bg-gray-50">
                        <td class="py-4 pr-6 font-mono text-sm"><?= htmlspecialchars($item['code']) ?></td>
                        <td class="py-4 pr-6"><?= htmlspecialchars($item['naam']) ?></td>
                        <td class="py-4 pr-6 text-center font-bold"><?= $item['aantal'] ?></td>
                        <td class="py-4 pr-6">
                            <?php if ($item['gereserveerd']): ?>
                                <span class="px-2 py-1 text-xs font-bold uppercase bg-[#E0158A] text-white">Gereserveerd</span>
                            <?php else: ?>
                                <span class="px-2 py-1 text-xs font-bold uppercase border border-black">Beschikbaar</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-4">
                            <div class="flex justify-end gap-2">
                                <button class="px-3 py-1.5 text-sm font-medium border border-black hover:bg-black hover:text-white">Tel</button>
                                <button class="px-3 py-1.5 text-sm font-medium bg-[#E0158A] text-white hover:bg-[#B8106F]">Reserveer</button>
                                <button class="px-3 py-1.5 text-sm font-medium bg-black text-white hover:bg-gray-800">Verwijder</button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
