package model;

public class Hasta extends Kisi {
    private String tcNo;
    private String dogumTarihi;
    private String cinsiyet;
    private String kanGrubu;

    public Hasta() {
        super();
    }

    public Hasta(int id, String tcNo, String ad, String soyad, String dogumTarihi,
                 String cinsiyet, String telefon, String kanGrubu) {
        super(id, ad, soyad, telefon);
        this.tcNo = tcNo;
        this.dogumTarihi = dogumTarihi;
        this.cinsiyet = cinsiyet;
        this.kanGrubu = kanGrubu;
    }

    public String getTcNo() {
        return tcNo;
    }

    public void setTcNo(String tcNo) {
        this.tcNo = tcNo;
    }

    public String getDogumTarihi() {
        return dogumTarihi;
    }

    public void setDogumTarihi(String dogumTarihi) {
        this.dogumTarihi = dogumTarihi;
    }

    public String getCinsiyet() {
        return cinsiyet;
    }

    public void setCinsiyet(String cinsiyet) {
        this.cinsiyet = cinsiyet;
    }

    public String getKanGrubu() {
        return kanGrubu;
    }

    public void setKanGrubu(String kanGrubu) {
        this.kanGrubu = kanGrubu;
    }

    @Override
    public String ozetBilgi() {
        return "[Hasta] " + getTamAd().trim() + " | TC: " + tcNo +
               " | Kan: " + (kanGrubu == null || kanGrubu.isEmpty() ? "-" : kanGrubu);
    }
}