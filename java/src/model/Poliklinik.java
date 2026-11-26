package model;

public class Poliklinik {
    private int id;
    private String ad;
    private String konum;
    private int gunlukKapasite;
    private int bekleyenSayisi;

    public Poliklinik() {
    }

    public Poliklinik(int id, String ad, String konum, int gunlukKapasite, int bekleyenSayisi) {
        this.id = id;
        this.ad = ad;
        this.konum = konum;
        this.gunlukKapasite = gunlukKapasite;
        this.bekleyenSayisi = bekleyenSayisi;
    }

    public int getId() {
        return id;
    }

    public void setId(int id) {
        this.id = id;
    }

    public String getAd() {
        return ad;
    }

    public void setAd(String ad) {
        this.ad = ad;
    }

    public String getKonum() {
        return konum;
    }

    public void setKonum(String konum) {
        this.konum = konum;
    }

    public int getGunlukKapasite() {
        return gunlukKapasite;
    }

    public void setGunlukKapasite(int gunlukKapasite) {
        this.gunlukKapasite = gunlukKapasite;
    }

    public int getBekleyenSayisi() {
        return bekleyenSayisi;
    }

    public void setBekleyenSayisi(int bekleyenSayisi) {
        this.bekleyenSayisi = bekleyenSayisi;
    }

    @Override
    public String toString() {
        return ad + " (" + konum + ")";
    }
}