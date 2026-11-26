package model;

public class Muayene {
    private int id;
    private int randevuId;
    private String sikayet;
    private String tani;
    private String recete;

    public Muayene() {
    }

    public Muayene(int id, int randevuId, String sikayet, String tani, String recete) {
        this.id = id;
        this.randevuId = randevuId;
        this.sikayet = sikayet;
        this.tani = tani;
        this.recete = recete;
    }

    public int getId() {
        return id;
    }

    public void setId(int id) {
        this.id = id;
    }

    public int getRandevuId() {
        return randevuId;
    }

    public void setRandevuId(int randevuId) {
        this.randevuId = randevuId;
    }

    public String getSikayet() {
        return sikayet;
    }

    public void setSikayet(String sikayet) {
        this.sikayet = sikayet;
    }

    public String getTani() {
        return tani;
    }

    public void setTani(String tani) {
        this.tani = tani;
    }

    public String getRecete() {
        return recete;
    }

    public void setRecete(String recete) {
        this.recete = recete;
    }
}