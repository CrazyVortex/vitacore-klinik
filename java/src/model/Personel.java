package model;

public class Personel extends Kisi {
    private String kullaniciAdi;
    private String rol;

    public Personel() {
        super();
    }

    public Personel(int id, String ad, String soyad, String telefon,
                    String kullaniciAdi, String rol) {
        super(id, ad, soyad, telefon);
        this.kullaniciAdi = kullaniciAdi;
        this.rol = rol;
    }

    public String getKullaniciAdi() {
        return kullaniciAdi;
    }

    public void setKullaniciAdi(String kullaniciAdi) {
        this.kullaniciAdi = kullaniciAdi;
    }

    public String getRol() {
        return rol;
    }

    public void setRol(String rol) {
        this.rol = rol;
    }

    @Override
    public String ozetBilgi() {
        return "[Personel] " + getTamAd().trim() + " (" + kullaniciAdi + " - Rol: " + rol + ")";
    }
}