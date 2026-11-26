package model;

public class Doktor extends Kisi {
    private String unvan;
    private int poliklinikId;
    private String poliklinikAd;

    public Doktor() {
        super();
    }

    public Doktor(int id, String unvan, String ad, String soyad, String telefon,
                  int poliklinikId, String poliklinikAd) {
        super(id, ad, soyad, telefon);
        this.unvan = unvan;
        this.poliklinikId = poliklinikId;
        this.poliklinikAd = poliklinikAd;
    }

    public String getUnvan() {
        return unvan;
    }

    public void setUnvan(String unvan) {
        this.unvan = unvan;
    }

    public int getPoliklinikId() {
        return poliklinikId;
    }

    public void setPoliklinikId(int poliklinikId) {
        this.poliklinikId = poliklinikId;
    }

    public String getPoliklinikAd() {
        return poliklinikAd;
    }

    public void setPoliklinikAd(String poliklinikAd) {
        this.poliklinikAd = poliklinikAd;
    }

    public String getUnvanliAd() {
        return (unvan == null ? "" : unvan.trim() + " ") + getTamAd().trim();
    }

    @Override
    public String ozetBilgi() {
        return "[Doktor] " + getUnvanliAd() + " (" +
               (poliklinikAd == null ? "Poliklinik #" + poliklinikId : poliklinikAd) + ")";
    }
}