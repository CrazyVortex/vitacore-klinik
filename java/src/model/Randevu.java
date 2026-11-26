package model;

public class Randevu {
    private int id;
    private int hastaId;
    private int doktorId;
    private int poliklinikId;
    private String tarih;
    private String saat;
    private String durum;
    private String notlar;

    public Randevu() {
    }

    public Randevu(int id, int hastaId, int doktorId, int poliklinikId,
                   String tarih, String saat, String durum, String notlar) {
        this.id = id;
        this.hastaId = hastaId;
        this.doktorId = doktorId;
        this.poliklinikId = poliklinikId;
        this.tarih = tarih;
        this.saat = saat;
        this.durum = durum;
        this.notlar = notlar;
    }

    public int getId() {
        return id;
    }

    public void setId(int id) {
        this.id = id;
    }

    public int getHastaId() {
        return hastaId;
    }

    public void setHastaId(int hastaId) {
        this.hastaId = hastaId;
    }

    public int getDoktorId() {
        return doktorId;
    }

    public void setDoktorId(int doktorId) {
        this.doktorId = doktorId;
    }

    public int getPoliklinikId() {
        return poliklinikId;
    }

    public void setPoliklinikId(int poliklinikId) {
        this.poliklinikId = poliklinikId;
    }

    public String getTarih() {
        return tarih;
    }

    public void setTarih(String tarih) {
        this.tarih = tarih;
    }

    public String getSaat() {
        return saat;
    }

    public void setSaat(String saat) {
        this.saat = saat;
    }

    public String getDurum() {
        return durum;
    }

    public void setDurum(String durum) {
        this.durum = durum;
    }

    public String getNotlar() {
        return notlar;
    }

    public void setNotlar(String notlar) {
        this.notlar = notlar;
    }
}