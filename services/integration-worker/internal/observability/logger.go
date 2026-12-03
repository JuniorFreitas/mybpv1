package observability

import (
	"io"
	"log/slog"
	"os"
	"strings"

	"github.com/mybp/integration-worker/internal/security"
)

// NewLogger cria logger JSON estruturado para CloudWatch com redação automática de campos sensíveis.
func NewLogger(w io.Writer) *slog.Logger {
	if w == nil {
		w = os.Stdout
	}
	handler := slog.NewJSONHandler(w, &slog.HandlerOptions{
		Level: slog.LevelInfo,
		ReplaceAttr: func(_ []string, a slog.Attr) slog.Attr {
			lower := strings.ToLower(a.Key)
			switch lower {
			case "password", "senha", "secret", "token", "cookie", "authorization", "credentials":
				return slog.String(a.Key, "[REDACTED]")
			}
			if a.Value.Kind() == slog.KindString {
				return slog.String(a.Key, security.SanitizeMessage(a.Value.String(), 500))
			}
			return a
		},
	})
	return slog.New(handler)
}
