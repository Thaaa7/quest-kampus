"""Ilustrasi piksel "kampus malam" untuk Kampus Quest (orisinal, dibuat untuk proyek ini).

Jalankan: python3 resources/art/kampus-malam.py > public/images/kampus-malam.svg
Grid 160 x 90 piksel; setiap piksel jadi satu <rect>, digabung per baris supaya file kecil.
"""
import random

W, H = 160, 90
SKY = ["#0B1022", "#0E1428", "#121A33", "#151E38"]
grid = [[None] * W for _ in range(H)]


def px(x, y, c):
    if 0 <= x < W and 0 <= y < H:
        grid[y][x] = c


def rect(x0, y0, w, h, c):
    for y in range(y0, y0 + h):
        for x in range(x0, x0 + w):
            px(x, y, c)


random.seed(11)

# Langit bertingkat (tanpa gradien halus, tetap piksel).
for y in range(H):
    band = min(3, y * 4 // 70)
    for x in range(W):
        px(x, y, SKY[band])

# Bintang: kebanyakan krem, sebagian teal.
for _ in range(70):
    x, y = random.randrange(W), random.randrange(48)
    px(x, y, "#FAF7EE" if random.random() < 0.75 else "#84E4DB")
for x, y in [(22, 8), (96, 14), (60, 6)]:  # bintang besar berbentuk plus
    for dx, dy in [(0, 0), (1, 0), (-1, 0), (0, 1), (0, -1)]:
        px(x + dx, y + dy, "#FFE4A4")

# Bulan emas dengan kawah.
cx, cy, r = 134, 16, 8
for y in range(cy - r, cy + r + 1):
    for x in range(cx - r, cx + r + 1):
        if (x - cx) ** 2 + (y - cy) ** 2 <= r * r:
            px(x, y, "#FFD27C")
for x, y in [(131, 13), (132, 13), (137, 19), (138, 19), (136, 12)]:
    px(x, y, "#E0AE55")

# Bukit jauh.
for x in range(W):
    top = 52 + int(4 * ((x * 7919) % 13) / 13) - (6 if 40 < x < 70 else 0)
    rect(x, top, 1, H - top, "#0E152B")

# Gedung utama (kiri tengah): tiga lantai, atap, jendela menyala acak.
gx, gy, gw, gh = 18, 34, 70, 40
rect(gx - 2, gy - 4, gw + 4, 4, "#354461")          # atap
rect(gx, gy, gw, gh, "#202B49")                      # dinding
rect(gx + 30, gy - 12, 10, 8, "#2A3758")             # menara jam
rect(gx + 32, gy - 10, 6, 5, "#FAF7EE")              # muka jam
px(gx + 35, gy - 9, "#0B1022"); px(gx + 35, gy - 8, "#0B1022"); px(gx + 36, gy - 8, "#0B1022")
for row in range(3):
    for col in range(9):
        wx, wy = gx + 4 + col * 7, gy + 4 + row * 11
        if 26 <= wx - gx <= 48 and row == 2:
            continue  # ruang untuk pintu dan stiker QR
        lit = random.random() < 0.55
        rect(wx, wy, 4, 5, "#FFD27C" if lit else "#0E152B")
        if lit:
            rect(wx, wy, 4, 1, "#FFE4A4")
# Pintu utama dan stiker QR di sampingnya.
rect(gx + 30, gy + 26, 10, 14, "#151E38")
rect(gx + 31, gy + 27, 8, 13, "#84E4DB")
rect(gx + 34, gy + 27, 1, 13, "#151E38")
qr = ["11101", "10101", "11011", "00101", "11111"]
for j, line in enumerate(qr):
    for i, ch in enumerate(line):
        px(gx + 43 + i, gy + 28 + j, "#0B1022" if ch == "1" else "#FAF7EE")
rect(gx + 42, gy + 27, 7, 1, "#FAF7EE"); rect(gx + 42, gy + 33, 7, 1, "#FAF7EE")
rect(gx + 42, gy + 27, 1, 7, "#FAF7EE"); rect(gx + 48, gy + 27, 1, 7, "#FAF7EE")

# Gedung kedua (kanan), lebih kecil.
bx, by, bw, bh = 104, 46, 40, 28
rect(bx - 2, by - 3, bw + 4, 3, "#354461")
rect(bx, by, bw, bh, "#1A2440")
for row in range(2):
    for col in range(5):
        wx, wy = bx + 4 + col * 7, by + 5 + row * 10
        lit = random.random() < 0.45
        rect(wx, wy, 4, 5, "#FFD27C" if lit else "#0E152B")

# Tanah, jalan setapak, lampu taman teal.
rect(0, 74, W, 16, "#151E38")
rect(0, 74, W, 1, "#354461")
for x in range(0, W, 6):
    rect(x, 81, 3, 1, "#202B49")
for lx in (8, 96, 152):
    rect(lx, 62, 1, 12, "#7586A7")
    rect(lx - 1, 60, 3, 2, "#84E4DB")
    for dx, dy in [(-2, 61), (2, 61), (0, 58)]:
        px(lx + dx, dy, "#1D3350")

# Pohon pinus piksel.
for tx in (92, 150, 4):
    for i, w in enumerate([1, 3, 3, 5, 5, 7]):
        rect(tx - w // 2, 58 + i * 2, w, 2, "#1C3B3A" if i % 2 else "#24504C")
    rect(tx, 70, 1, 4, "#354461")

# Keluaran: satu <rect> per deret warna sama di tiap baris.
out = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" shape-rendering="crispEdges" role="img" aria-label="Ilustrasi piksel gedung kampus pada malam hari">']
for y in range(H):
    x = 0
    while x < W:
        c = grid[y][x]
        run = 1
        while x + run < W and grid[y][x + run] == c:
            run += 1
        out.append(f'<rect x="{x}" y="{y}" width="{run}" height="1" fill="{c}"/>')
        x += run
out.append("</svg>")
print("".join(out))
