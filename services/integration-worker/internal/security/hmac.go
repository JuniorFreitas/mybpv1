package security

import (
	"crypto/hmac"
	"crypto/rand"
	"crypto/sha256"
	"encoding/hex"
	"fmt"
	"net/http"
	"strconv"
	"strings"
	"time"
)

const (
	HeaderKeyID         = "X-Mybp-Key-Id"
	HeaderTimestamp     = "X-Mybp-Timestamp"
	HeaderNonce         = "X-Mybp-Nonce"
	HeaderContentSHA256 = "X-Mybp-Content-SHA256"
	HeaderSignature     = "X-Mybp-Signature"
)

// Signer gera cabeçalhos HMAC-SHA256 compatíveis com o InternalSignatureService do Laravel.
type Signer struct {
	KeyID  string
	Secret string
	Now    func() time.Time
}

// SignRequest aplica os cabeçalhos de autenticação e integridade do corpo na requisição HTTP.
func (s *Signer) SignRequest(req *http.Request, rawBody []byte) error {
	if s.KeyID == "" || s.Secret == "" {
		return fmt.Errorf("hmac key_id and secret are required")
	}

	nowFn := s.Now
	if nowFn == nil {
		nowFn = time.Now
	}

	ts := strconv.FormatInt(nowFn().UTC().Unix(), 10)
	nonce, err := randomNonce()
	if err != nil {
		return err
	}

	bodyHashBytes := sha256.Sum256(rawBody)
	bodyHash := hex.EncodeToString(bodyHashBytes[:])

	path := "/" + strings.TrimLeft(req.URL.Path, "/")
	canonical := strings.ToUpper(req.Method) + "\n" + path + "\n" + ts + "\n" + nonce + "\n" + bodyHash

	mac := hmac.New(sha256.New, []byte(s.Secret))
	_, _ = mac.Write([]byte(canonical))
	signature := hex.EncodeToString(mac.Sum(nil))

	req.Header.Set(HeaderKeyID, s.KeyID)
	req.Header.Set(HeaderTimestamp, ts)
	req.Header.Set(HeaderNonce, nonce)
	req.Header.Set(HeaderContentSHA256, bodyHash)
	req.Header.Set(HeaderSignature, signature)

	return nil
}

func randomNonce() (string, error) {
	b := make([]byte, 16)
	if _, err := rand.Read(b); err != nil {
		return "", fmt.Errorf("generate nonce: %w", err)
	}
	return hex.EncodeToString(b), nil
}
