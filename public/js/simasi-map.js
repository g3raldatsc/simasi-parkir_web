/**
 * SimasiMap: komponen peta parkir (membutuhkan jQuery dan Bootstrap Icons).
 *
 * Pemakaian:
 *   SimasiMap.render('#peta', data, {
 *       route: [{x: 7, y: 0}, {x: 7, y: 1}, ...],   // rute dari gerbang ke slot (opsional)
 *       highlightSlotId: 5,                          // slot yang disorot (opsional)
 *       animate: true,                               // rute ditandai bertahap (opsional)
 *       onSlotClick: function (slot, sel) {}         // aksi saat slot diklik (opsional)
 *   });
 *
 * Catatan: bangunan berlabel (Pos, Gudang, Gedung) harus berbentuk persegi panjang
 * yang menyatu, karena digambar sebagai satu kotak besar.
 */
(function (window, $) {
    "use strict";

    var TEKS_STATUS = {
        available: "Kosong",
        occupied: "Terisi",
        inactive: "Nonaktif",
    };

    function kunci(x, y) {
        return x + "," + y;
    }

    // y = 0 berada di baris paling bawah (gerbang), y terbesar di baris paling atas
    function posisi(el, x1, x2, y1, y2, tinggi) {
        el.style.gridColumn = x1 + 1 + " / " + (x2 + 2);
        el.style.gridRow = tinggi - y2 + " / " + (tinggi - y1 + 1);
    }

    function render(selector, data, opsi) {
        var o = $.extend(
            {
                route: [],
                highlightSlotId: null,
                animate: false,
                onSlotClick: null,
            },
            opsi,
        );

        var $peta = $(selector);
        if (!$peta.length) {
            return;
        }

        // Hentikan animasi rute dari render sebelumnya
        ($peta.data("smTimers") || []).forEach(clearTimeout);
        var timers = [];
        $peta.data("smTimers", timers);

        var el = $peta[0];
        el.style.setProperty("--cols", data.width);
        el.style.setProperty("--rows", data.height);
        $peta.empty();

        // Indeks urutan tiap sel dalam rute: "x,y" => 0, 1, 2, ...
        var urutanRute = {};
        o.route.forEach(function (t, i) {
            urutanRute[kunci(t.x, t.y)] = i;
        });

        var elemenRute = []; // elemen sel menurut urutan rute
        var bangunan = {}; // label => batas persegi panjang

        data.cells.forEach(function (c) {
            var $c;

            // Bangunan berlabel dikumpulkan dulu, digambar sebagai satu kotak
            if (c.type === "building" && c.label) {
                var b = bangunan[c.label];
                if (!b) {
                    b = bangunan[c.label] = {
                        minX: c.x,
                        maxX: c.x,
                        minY: c.y,
                        maxY: c.y,
                    };
                }
                b.minX = Math.min(b.minX, c.x);
                b.maxX = Math.max(b.maxX, c.x);
                b.minY = Math.min(b.minY, c.y);
                b.maxY = Math.max(b.maxY, c.y);
                return;
            }

            if (c.type === "slot" && c.slot) {
                $c = $("<div>")
                    .addClass("sm-cell sm-slot sm-" + c.slot.status)
                    .text(c.slot.code)
                    .attr(
                        "title",
                        c.slot.code + " - " + TEKS_STATUS[c.slot.status],
                    );

                if (
                    o.highlightSlotId !== null &&
                    Number(c.slot.id) === Number(o.highlightSlotId)
                ) {
                    $c.addClass("sm-selected");
                }
                if (typeof o.onSlotClick === "function") {
                    $c.addClass("sm-clickable").on("click", function () {
                        o.onSlotClick(c.slot, c);
                    });
                }
            } else if (c.type === "gate") {
                $c = $("<div>")
                    .addClass("sm-cell sm-gate")
                    .attr("title", "Gerbang masuk")
                    .append('<i class="bi bi-box-arrow-in-up"></i>');
            } else if (c.type === "road") {
                $c = $("<div>").addClass("sm-cell sm-road");
            } else {
                $c = $("<div>").addClass("sm-cell sm-wall");
            }

            posisi($c[0], c.x, c.x, c.y, c.y, data.height);
            $peta.append($c);

            var k = kunci(c.x, c.y);
            if (k in urutanRute) {
                elemenRute[urutanRute[k]] = $c;
            }
        });

        // Gambar bangunan berlabel
        Object.keys(bangunan).forEach(function (nama) {
            var b = bangunan[nama];
            var $b = $("<div>").addClass("sm-block").text(nama);
            posisi($b[0], b.minX, b.maxX, b.minY, b.maxY, data.height);
            $peta.append($b);
        });

        // Tandai rute, langsung atau bertahap
        elemenRute.forEach(function ($c, i) {
            if (o.animate) {
                timers.push(
                    setTimeout(function () {
                        $c.addClass("sm-route");
                    }, i * 80),
                );
            } else {
                $c.addClass("sm-route");
            }
        });
    }

    window.SimasiMap = { render: render };
})(window, jQuery);
