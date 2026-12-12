<div
    x-cloak
    x-show="modalOpen"
    x-transition.opacity.duration.150ms
    @keydown.escape.window="closeQuickModal()"
    style="position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 9998; width: 100vw; height: 100vh; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(15, 23, 42, 0.45); backdrop-filter: blur(2px); box-sizing: border-box;">
    <div
        @click.outside="closeQuickModal()"
        style="width: 100%; max-width: 460px; margin: auto; background: #ffffff; border-radius: 14px; box-shadow: 0 20px 35px -10px rgba(0, 0, 0, 0.28); border: 1px solid #e5e7eb; overflow: hidden; box-sizing: border-box;">
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; border-bottom: 1px solid #e5e7eb; background: #f9fafb;">
            <div style="display: flex; align-items: center; gap: 8px; font-weight: 700; font-size: 14px; color: #111827;">
                <span>🗓️</span>
                <span>Tambah Jadwal Baru</span>
            </div>
            <button
                type="button"
                @click="closeQuickModal()"
                style="border: none; background: transparent; color: #6b7280; font-size: 18px; line-height: 1; cursor: pointer; padding: 2px 6px; border-radius: 6px;"
                title="Tutup">
                ×
            </button>
        </div>

        <form @submit.prevent="submitQuickSchedule()" style="padding: 16px; display: flex; flex-direction: column; gap: 12px;">
            <div>
                <input
                    type="text"
                    x-ref="titleInput"
                    x-model="form.title"
                    placeholder="Tambahkan judul kegiatan..."
                    required
                    style="width: 100%; border: none; border-bottom: 2px solid #16a34a; padding: 6px 4px; font-size: 16px; font-weight: 600; color: #111827; outline: none; background: transparent; box-sizing: border-box;" />
            </div>

            <div style="display: grid; grid-template-columns: 1.25fr 1fr 1fr; gap: 8px; background: #f9fafb; padding: 10px; border-radius: 8px; border: 1px solid #e5e7eb;">
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 600; color: #4b5563; margin-bottom: 3px;">Tanggal</label>
                    <input
                        type="date"
                        x-model="form.date"
                        required
                        style="width: 100%; font-size: 12px; font-weight: 600; color: #111827; border: 1px solid #d1d5db; border-radius: 6px; padding: 4px 6px; background: #ffffff; box-sizing: border-box;" />
                </div>
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 600; color: #4b5563; margin-bottom: 3px;">Mulai</label>
                    <input
                        type="time"
                        x-model="form.start_time"
                        required
                        style="width: 100%; font-size: 12px; font-weight: 600; color: #111827; border: 1px solid #d1d5db; border-radius: 6px; padding: 4px 6px; background: #ffffff; box-sizing: border-box;" />
                </div>
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 600; color: #4b5563; margin-bottom: 3px;">Selesai</label>
                    <input
                        type="time"
                        x-model="form.end_time"
                        required
                        style="width: 100%; font-size: 12px; font-weight: 600; color: #111827; border: 1px solid #d1d5db; border-radius: 6px; padding: 4px 6px; background: #ffffff; box-sizing: border-box;" />
                </div>
            </div>

            <div>
                <label style="display: block; font-size: 11.5px; font-weight: 600; color: #374151; margin-bottom: 6px;">Kategori</label>
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px;">
                    <label style="display: flex; align-items: center; gap: 6px; padding: 6px 9px; border: 1px solid #e5e7eb; border-radius: 7px; font-size: 11.5px; cursor: pointer; background: #ffffff;">
                        <input type="radio" value="pekerjaan" x-model="form.category" />
                        <span>💼 Pekerjaan</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 6px; padding: 6px 9px; border: 1px solid #e5e7eb; border-radius: 7px; font-size: 11.5px; cursor: pointer; background: #ffffff;">
                        <input type="radio" value="desa" x-model="form.category" />
                        <span>🌾 Warga Desa</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 6px; padding: 6px 9px; border: 1px solid #e5e7eb; border-radius: 7px; font-size: 11.5px; cursor: pointer; background: #ffffff;">
                        <input type="radio" value="keluarga" x-model="form.category" />
                        <span>👨‍👩‍👧‍👦 Keluarga</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 6px; padding: 6px 9px; border: 1px solid #e5e7eb; border-radius: 7px; font-size: 11.5px; cursor: pointer; background: #ffffff;">
                        <input type="radio" value="pribadi" x-model="form.category" />
                        <span>☕ Pribadi</span>
                    </label>
                </div>
            </div>

            <div>
                <label style="display: block; font-size: 11.5px; font-weight: 600; color: #374151; margin-bottom: 4px;">Tempat / Link (Opsional)</label>
                <input
                    type="text"
                    x-model="form.location_name"
                    placeholder="Contoh: Ruang Rapat / Link Zoom..."
                    style="width: 100%; font-size: 12.5px; border: 1px solid #d1d5db; border-radius: 7px; padding: 7px 10px; outline: none; box-sizing: border-box;" />
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px; padding-top: 6px; border-top: 1px solid #f3f4f6;">
                <button
                    type="button"
                    @click="closeQuickModal()"
                    style="padding: 7px 13px; font-size: 12.5px; font-weight: 600; color: #374151; background: #f3f4f6; border: none; border-radius: 7px; cursor: pointer;">
                    Batal
                </button>
                <button
                    type="submit"
                    :disabled="submitting"
                    style="padding: 7px 16px; font-size: 12.5px; font-weight: 600; color: #ffffff; background: #16a34a; border: none; border-radius: 7px; cursor: pointer;">
                    <span x-text="submitting ? 'Menyimpan...' : 'Simpan Jadwal'"></span>
                </button>
            </div>
        </form>
    </div>
</div>