FROM golang:1.24-alpine
WORKDIR /app
COPY go.mod ./
COPY main.go main_test.go ./
RUN go vet ./... && go test ./... && go build -o /out/healthcheck .
CMD ["/out/healthcheck"]
