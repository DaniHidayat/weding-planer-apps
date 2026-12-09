<script setup lang="ts">
import LegalLayout from '../../Layouts/LegalLayout.vue';

const sections = [
    { id: 'tentang-layanan', label: '1. Tentang layanan' },
    { id: 'akun', label: '2. Akun Anda' },
    { id: 'konten', label: '3. Rencana dan konten' },
    { id: 'penggunaan', label: '4. Penggunaan yang wajar' },
    { id: 'layanan-pihak-ketiga', label: '5. Fitur dan pihak ketiga' },
    { id: 'ketersediaan', label: '6. Informasi dan ketersediaan' },
    { id: 'perubahan', label: '7. Perubahan ketentuan' },
    { id: 'kontak', label: '8. Kontak' },
];
</script>

<template>
    <LegalLayout
        title="Syarat dan Ketentuan"
        description="Harap baca ketentuan ini sebelum menggunakan layanan Bismillah Wedding Planner."
        updated="9 Desember 2026"
        :sections="sections"
    >
        <p class="rounded-2xl bg-cream p-5 text-sm leading-6 text-charcoal/70">
            Ketentuan ini mengatur penggunaan layanan <strong class="font-semibold text-charcoal">Bismillah Wedding Planner</strong>. Dengan membuat akun atau menggunakan layanan, Anda dianggap telah membaca, memahami, dan menyetujui ketentuan di bawah ini.
        </p>

        <section id="tentang-layanan" class="scroll-mt-28">
            <div class="flex items-start gap-4">
                <span class="grid h-9 w-9 flex-none place-items-center rounded-xl bg-sage/10 font-display text-sm font-semibold text-sage">01</span>
                <div>
                    <h2 class="font-display text-xl text-charcoal">Tentang layanan</h2>
                    <p class="mt-3 text-sm leading-6 text-charcoal/65">
                        Bismillah Wedding Planner menyediakan alat bantu daring untuk membantu Anda mengatur rencana pernikahan, anggaran, linimasa, daftar tamu, vendor, dan informasi terkait lainnya. Ketentuan ini berlaku setiap kali Anda mengakses atau menggunakan layanan.
                    </p>
                </div>
            </div>
        </section>

        <section id="akun" class="scroll-mt-28">
            <div class="flex items-start gap-4">
                <span class="grid h-9 w-9 flex-none place-items-center rounded-xl bg-sage/10 font-display text-sm font-semibold text-sage">02</span>
                <div>
                    <h2 class="font-display text-xl text-charcoal">Akun Anda</h2>
                    <p class="mt-3 text-sm leading-6 text-charcoal/65">
                        Berikan informasi akun yang akurat, jaga kerahasiaan kredensial masuk Anda, dan beri tahu kami apabila Anda menduga ada pihak lain yang mengakses akun Anda tanpa izin. Anda bertanggung jawab atas aktivitas yang dilakukan melalui akun Anda, kecuali ditentukan lain oleh hukum yang berlaku.
                    </p>
                </div>
            </div>
        </section>

        <section id="konten" class="scroll-mt-28">
            <div class="flex items-start gap-4">
                <span class="grid h-9 w-9 flex-none place-items-center rounded-xl bg-sage/10 font-display text-sm font-semibold text-sage">03</span>
                <div>
                    <h2 class="font-display text-xl text-charcoal">Rencana dan konten Anda</h2>
                    <p class="mt-3 text-sm leading-6 text-charcoal/65">
                        Anda tetap bertanggung jawab atas informasi yang Anda masukkan, termasuk anggaran, tanggal, data tamu, dan informasi vendor. Anda harus berhak mengirimkan informasi tersebut dan sebaiknya tidak memasukkan data yang tidak diperlukan untuk perencanaan Anda. Kami menyimpan dan memproses konten Anda hanya sejauh diperlukan untuk menjalankan, mengamankan, dan meningkatkan layanan.
                    </p>
                </div>
            </div>
        </section>

        <section id="penggunaan" class="scroll-mt-28">
            <div class="flex items-start gap-4">
                <span class="grid h-9 w-9 flex-none place-items-center rounded-xl bg-sage/10 font-display text-sm font-semibold text-sage">04</span>
                <div>
                    <h2 class="font-display text-xl text-charcoal">Penggunaan yang wajar</h2>
                    <p class="mt-3 text-sm leading-6 text-charcoal/65">
                        Jangan menggunakan layanan untuk melanggar hukum, merugikan orang lain, mengganggu layanan, mencoba mengakses secara tidak sah, menyebarkan kode berbahaya, atau mengirimkan konten yang tidak Anda miliki izinnya. Kami dapat membatasi akses apabila diperlukan secara wajar untuk melindungi pengguna, layanan, atau mematuhi hukum.
                    </p>
                </div>
            </div>
        </section>

        <section id="layanan-pihak-ketiga" class="scroll-mt-28">
            <div class="flex items-start gap-4">
                <span class="grid h-9 w-9 flex-none place-items-center rounded-xl bg-sage/10 font-display text-sm font-semibold text-sage">05</span>
                <div>
                    <h2 class="font-display text-xl text-charcoal">Fitur dan layanan pihak ketiga</h2>
                    <p class="mt-3 text-sm leading-6 text-charcoal/65">
                        Fitur, ketersediaan, dan ketentuan promosi dapat berubah sewaktu-waktu. Sebagian fitur dapat bergantung pada layanan pihak ketiga, seperti masuk dengan Google, pengiriman email, atau verifikasi CAPTCHA. Layanan pihak ketiga tersebut tunduk pada syarat dan kebijakan privasi mereka sendiri.
                    </p>
                </div>
            </div>
        </section>

        <section id="ketersediaan" class="scroll-mt-28">
            <div class="flex items-start gap-4">
                <span class="grid h-9 w-9 flex-none place-items-center rounded-xl bg-sage/10 font-display text-sm font-semibold text-sage">06</span>
                <div>
                    <h2 class="font-display text-xl text-charcoal">Informasi dan ketersediaan</h2>
                    <p class="mt-3 text-sm leading-6 text-charcoal/65">
                        Layanan ini merupakan alat bantu pengorganisasian dan bukan pengganti nasihat profesional maupun perjanjian dengan venue dan vendor. Anda bertanggung jawab untuk mengonfirmasi harga, ketersediaan, kontrak, pembayaran, dan pengaturan lain secara langsung kepada pihak terkait. Kami berupaya menjaga layanan tetap tersedia dan akurat, namun tidak menjamin akses yang selalu tanpa gangguan atau bebas dari kesalahan.
                    </p>
                </div>
            </div>
        </section>

        <section id="perubahan" class="scroll-mt-28">
            <div class="flex items-start gap-4">
                <span class="grid h-9 w-9 flex-none place-items-center rounded-xl bg-sage/10 font-display text-sm font-semibold text-sage">07</span>
                <div>
                    <h2 class="font-display text-xl text-charcoal">Perubahan ketentuan</h2>
                    <p class="mt-3 text-sm leading-6 text-charcoal/65">
                        Kami dapat memperbarui ketentuan ini seiring perubahan layanan atau apabila diwajibkan. Ketentuan terbaru akan diterbitkan pada halaman ini. Penggunaan layanan secara berkelanjutan setelah pembaruan berarti Anda menyetujui ketentuan yang telah diperbarui, sepanjang diizinkan oleh hukum yang berlaku.
                    </p>
                </div>
            </div>
        </section>

        <section id="kontak" class="scroll-mt-28">
            <div class="flex items-start gap-4">
                <span class="grid h-9 w-9 flex-none place-items-center rounded-xl bg-sage/10 font-display text-sm font-semibold text-sage">08</span>
                <div>
                    <h2 class="font-display text-xl text-charcoal">Kontak</h2>
                    <p class="mt-3 text-sm leading-6 text-charcoal/65">
                        Apabila Anda memiliki pertanyaan tentang ketentuan ini, silakan hubungi kami melalui detail kontak yang tersedia di situs web Bismillah Wedding Planner.
                    </p>
                    <a href="/#wo-contact" class="mt-4 inline-flex min-h-10 items-center justify-center rounded-full bg-sage px-5 text-sm font-semibold text-white shadow-lg shadow-sage/20 transition hover:-translate-y-0.5 hover:bg-[#74834a]">
                        Hubungi tim kami
                    </a>
                </div>
            </div>
        </section>
    </LegalLayout>
</template>
