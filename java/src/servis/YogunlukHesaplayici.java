package servis;

import java.util.List;
import model.Randevu;

public class YogunlukHesaplayici {

    public int bekleyenRandevuSay(List<Randevu> randevular, int doktorId, String tarih) {
        int sayac = 0;
        if (randevular == null) {
            return 0;
        }
        for (Randevu r : randevular) {
            if (r.getDoktorId() == doktorId
                    && tarih.equals(r.getTarih())
                    && "bekliyor".equalsIgnoreCase(r.getDurum())) {
                sayac++;
            }
        }
        return sayac;
    }

    public int tahminiBeklemeDakika(int bekleyenSayisi, int ortalamaDk) {
        int guvenliBekleyen = Math.max(0, bekleyenSayisi);
        int guvenliOrtalama = Math.max(1, ortalamaDk);
        return guvenliBekleyen * guvenliOrtalama;
    }

    public int yogunlukOraniHesapla(int aktifRandevuSayisi, int gunlukKapasite) {
        int guvenliKapasite = Math.max(1, gunlukKapasite);
        int guvenliAktif = Math.max(0, aktifRandevuSayisi);
        return (int) Math.round((guvenliAktif * 100.0) / guvenliKapasite);
    }

    public String yogunlukSeviyesiBelirle(int aktifRandevuSayisi, int gunlukKapasite) {
        int oran = yogunlukOraniHesapla(aktifRandevuSayisi, gunlukKapasite);
        if (oran >= 81) {
            return "KRITIK";
        } else if (oran >= 51) {
            return "YOGUN";
        } else {
            return "NORMAL";
        }
    }

    public String rolYetkiAciklamasi(String rol) {
        if (rol == null) {
            return "Rol tanimsiz";
        }
        switch (rol.toLowerCase()) {
            case "admin":
                return "Bashekim / Yonetic: Tum ozetler, poliklinik/doktor yonetimi ve tum kayitlara erisim.";
            case "doktor":
                return "Doktor: Kendi randevulari, muayene/tani/recete kaydi ve hasta gecmisi.";
            case "danisma":
                return "Danisma / Sekreter: Hasta kayit, randevu olusturma/iptal ve yogunluk/slot takibi.";
            default:
                return "Standart kullanici";
        }
    }

    public String durumEtiketi(String durum) {
        if (durum == null) {
            return "Bilinmiyor";
        }
        switch (durum.toLowerCase()) {
            case "bekliyor":
                return "Bekliyor";
            case "muayenede":
                return "Muayenede";
            case "tamamlandi":
                return "Tamamlandi";
            case "iptal":
                return "Iptal";
            default:
                return durum;
        }
    }
}