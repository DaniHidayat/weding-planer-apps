<script setup lang="ts">
import LegalLayout from '../../Layouts/LegalLayout.vue';

const sections = [
    { id: 'informasi', label: '1. Informasi yang ditangani' },
    { id: 'penggunaan', label: '2. Cara kami menggunakan' },
    { id: 'pihak-ketiga', label: '3. Penyedia layanan' },
    { id: 'cookie', label: '4. Cookie dan sesi' },
    { id: 'keamanan', label: '5. Penyimpanan dan keamanan' },
    { id: 'pilihan', label: '6. Pilihan dan permintaan' },
    { id: 'perubahan', label: '7. Perubahan kebijakan' },
];
</script>

<template>
    <LegalLayout
        title="Kebijakan Privasi"
        description="Pelajari informasi apa saja yang ditangani Bismillah Wedding Planner dan bagaimana informasi tersebut digunakan."
        updated="9 Desember 2026"
        :sections="sections"
    >
        <p class="rounded-2xl bg-cream p-5 text-sm leading-6 text-charcoal/70">
            Kebijakan ini menjelaskan bagaimana <strong class="font-semibold text-charcoal">Bismillah Wedding Planner</strong> menangani informasi Anda saat menggunakan layanan. Dengan menggunakan layanan, Anda menyetujui praktik yang diuraikan di bawah ini.
        </p>

        <section id="informasi" class="scroll-mt-28">
            <div class="flex items-start gap-4">
                <span class="grid h-9 w-9 flex-none place-items-center rounded-xl bg-sage/10 font-display text-sm font-semibold text-sage">01</span>
                <div>
                    <h2 class="font-display text-xl text-charcoal">Informasi yang kami tangani</h2>
                    <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6 text-charcoal/65">
                        <li>Detail akun seperti nama, alamat email, dan nomor telepon apabila Anda memberikannya.</li>
                        <li>Informasi perencanaan pernikahan yang Anda tambahkan, seperti tanggal, anggaran, tugas, daftar tamu, detail vendor, hadiah, dan jadwal acara.</li>
                        <li>Informasi yang Anda kirim melalui formulir, termasuk pertanyaan Wedding Organizer dan detail bisnis opsional yang Anda berikan.</li>
                        <li>Informasi teknis dan keamanan dasar yang diperlukan untuk menjalankan layanan, seperti data sesi dan permintaan.</li>
                    </ul>
                </div>
            </div>
        </section>

        <section id="penggunaan" class="scroll-mt-28">
            <div class="flex items-start gap-4">
                <span class="grid h-9 w-9 flex-none place-items-center rounded-xl bg-sage/10 font-display text-sm font-semibold text-sage">02</span>
                <div>
                    <h2 class="font-display text-xl text-charcoal">Cara kami menggunakan informasi</h2>
                    <p class="mt-3 text-sm leading-6 text-charcoal/65">
                        Kami menggunakan informasi untuk membuat dan memelihara akun, menyediakan fitur perencanaan, menanggapi pertanyaan, mengirim pesan akun yang penting, melindungi layanan, mengatasi masalah, dan memenuhi kewajiban hukum. Kami tidak menggunakan detail pertanyaan Wedding Organizer untuk pemasaran yang tidak terkait tanpa dasar atau izin yang sesuai.
                    </p>
                </div>
            </div>
        </section>

        <section id="pihak-ketiga" class="scroll-mt-28">
            <div class="flex items-start gap-4">
                <span class="grid h-9 w-9 flex-none place-items-center rounded-xl bg-sage/10 font-display text-sm font-semibold text-sage">03</span>
                <div>
                    <h2 class="font-display text-xl text-charcoal">Penyedia layanan dan pembagian</h2>
                    <p class="mt-3 text-sm leading-6 text-charcoal/65">
                        Kami dapat memproses informasi bersama penyedia yang mendukung hosting, penyimpanan, autentikasi, pengiriman email, keamanan, dan operasional layanan lainnya. Sebagai contoh, apabila Anda memilih masuk dengan Google atau menyelesaikan CAPTCHA, informasi terkait dikirim ke Google untuk menyediakan layanan tersebut. Kami tidak menjual informasi pribadi. Kami dapat mengungkapkan informasi apabila diwajibkan oleh hukum atau diperlukan untuk melindungi pengguna dan layanan.
                    </p>
                </div>
            </div>
        </section>

        <section id="cookie" class="scroll-mt-28">
            <div class="flex items-start gap-4">
                <span class="grid h-9 w-9 flex-none place-items-center rounded-xl bg-sage/10 font-display text-sm font-semibold text-sage">04</span>
                <div>
                    <h2 class="font-display text-xl text-charcoal">Cookie, sesi, dan pelacakan opsional</h2>
                    <p class="mt-3 text-sm leading-6 text-charcoal/65">
                        Cookie atau penyimpanan serupa dapat digunakan untuk sesi masuk, keamanan, mengingat preferensi, serta menghitung browser unik yang mengunjungi halaman utama per hari. Untuk penghitungan ini, aplikasi memakai ID acak di cookie dan menyimpan hash ID per tanggal; alamat IP tidak disimpan. Teknologi iklan atau analitik opsional hanya digunakan apabila diaktifkan dan setelah persetujuan yang berlaku diberikan. Anda dapat mengelola cookie melalui pengaturan peramban; menonaktifkan cookie esensial dapat memengaruhi proses masuk dan fitur lainnya.
                    </p>
                </div>
            </div>
        </section>

        <section id="keamanan" class="scroll-mt-28">
            <div class="flex items-start gap-4">
                <span class="grid h-9 w-9 flex-none place-items-center rounded-xl bg-sage/10 font-display text-sm font-semibold text-sage">05</span>
                <div>
                    <h2 class="font-display text-xl text-charcoal">Penyimpanan dan keamanan data</h2>
                    <p class="mt-3 text-sm leading-6 text-charcoal/65">
                        Kami menyimpan informasi selama diperlukan untuk menyediakan layanan, menangani permintaan, menjaga keamanan, dan memenuhi kewajiban hukum. Kami menggunakan langkah pengamanan yang wajar untuk melindungi informasi, namun tidak ada layanan daring yang dapat menjamin keamanan secara mutlak.
                    </p>
                </div>
            </div>
        </section>

        <section id="pilihan" class="scroll-mt-28">
            <div class="flex items-start gap-4">
                <span class="grid h-9 w-9 flex-none place-items-center rounded-xl bg-sage/10 font-display text-sm font-semibold text-sage">06</span>
                <div>
                    <h2 class="font-display text-xl text-charcoal">Pilihan dan permintaan Anda</h2>
                    <p class="mt-3 text-sm leading-6 text-charcoal/65">
                        Anda dapat meninjau dan memperbarui detail akun serta perencanaan tertentu di dalam aplikasi. Anda juga dapat meminta akses, koreksi, atau penghapusan informasi pribadi, sesuai hukum yang berlaku dan kebutuhan operasional. Gunakan detail kontak yang tersedia di situs web Bismillah Wedding Planner untuk mengajukan permintaan privasi.
                    </p>
                </div>
            </div>
        </section>

        <section id="perubahan" class="scroll-mt-28">
            <div class="flex items-start gap-4">
                <span class="grid h-9 w-9 flex-none place-items-center rounded-xl bg-sage/10 font-display text-sm font-semibold text-sage">07</span>
                <div>
                    <h2 class="font-display text-xl text-charcoal">Perubahan kebijakan</h2>
                    <p class="mt-3 text-sm leading-6 text-charcoal/65">
                        Kami dapat memperbarui kebijakan ini apabila praktik kami atau persyaratan hukum berubah. Versi terbaru akan tersedia pada halaman ini.
                    </p>
                </div>
            </div>
        </section>
    </LegalLayout>
</template>
